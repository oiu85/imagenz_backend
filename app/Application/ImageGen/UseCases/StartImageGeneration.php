<?php

namespace App\Application\ImageGen\UseCases;

use App\Application\ImageGen\DTO\PollDecision;
use App\Application\ImageGen\Ports\Clock;
use App\Application\ImageGen\Ports\ImageJobDispatcher;
use App\Application\ImageGen\Ports\ImageProviderClient;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\Services\ImagePolicy;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\JobStatus;
use App\Domain\ImageGen\ValueObjects\ProviderTaskId;

final class StartImageGeneration
{
    public function __construct(
        private readonly ImageJobRepository $repository,
        private readonly ImageProviderClient $providerClient,
        private readonly ImagePolicy $policy,
        private readonly Clock $clock,
        private readonly ImageJobDispatcher $dispatcher
    ) {
    }

    public function handle(string $jobId): PollDecision
    {
        $job = $this->repository->find(ImageJobId::fromString($jobId));
        if ($job === null) {
            return PollDecision::stop();
        }

        if (!in_array(
            $job->status(),
            [JobStatus::QUEUED, JobStatus::RETRYING],
            true
        )) {
            return PollDecision::stop();
        }

        $response = $this->providerClient->createImage(
            $job->prompt()->value(),
            $job->size()->toString(),
            $job->quality()->value,
            $job->userId()->value()
        );

        $now = $this->clock->now();

        if ($response->errorCode() !== null) {
            $handling = $this->policy->handleProviderError(
                $response->errorCode(),
                $response->errorMessage()
            );

            if ($handling->shouldRetry) {
                $job->markRetrying(
                    $response->errorCode(),
                    $handling->userMessage,
                    $now
                );
                $this->repository->save($job);

                $delay = $this->providerBackoffDelay($job->attempts());
                $this->dispatcher->dispatchStart(
                    ImageJobId::fromString($jobId),
                    $delay
                );

                return PollDecision::retry($delay);
            }

            if ($handling->status === JobStatus::BLOCKED) {
                $job->markBlocked(
                    $response->errorCode(),
                    $handling->userMessage,
                    $now
                );
            } elseif ($handling->status === JobStatus::LIMITED) {
                $job->markLimited(
                    $response->errorCode(),
                    $handling->userMessage,
                    $now
                );
            } else {
                $job->markFailed(
                    $response->errorCode(),
                    $handling->userMessage,
                    $now
                );
            }

            $this->repository->save($job);

            return PollDecision::stop();
        }

        $job->markProcessing(
            ProviderTaskId::fromString($response->taskId()),
            $response->requestId(),
            $now
        );
        $this->repository->save($job);

        $delay = (int) config('image_gen.polling.initial_delay_seconds');
        $this->dispatcher->dispatchPoll(ImageJobId::fromString($jobId), $delay);

        return PollDecision::retry($delay);
    }

    private function providerBackoffDelay(int $attempts): int
    {
        $delays = config('image_gen.polling.provider_backoff_seconds', []);
        if (empty($delays)) {
            return 10;
        }

        $index = max(0, min($attempts - 1, count($delays) - 1));

        return (int) $delays[$index];
    }
}
