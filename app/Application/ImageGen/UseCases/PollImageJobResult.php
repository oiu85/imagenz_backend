<?php

namespace App\Application\ImageGen\UseCases;

use App\Application\ImageGen\DTO\PollDecision;
use App\Application\ImageGen\DTO\ProviderResultStatus;
use App\Application\ImageGen\Ports\Clock;
use App\Application\ImageGen\Ports\ImageJobDispatcher;
use App\Application\ImageGen\Ports\ImageProviderClient;
use App\Application\ImageGen\Ports\ImageStorage;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\Services\ImagePolicy;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\JobStatus;

final class PollImageJobResult
{
    public function __construct(
        private readonly ImageJobRepository $repository,
        private readonly ImageProviderClient $providerClient,
        private readonly ImageStorage $storage,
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

        if (in_array(
            $job->status(),
            [
                JobStatus::SUCCESS,
                JobStatus::FAILED,
                JobStatus::BLOCKED,
                JobStatus::LIMITED,
            ],
            true
        )) {
            return PollDecision::stop();
        }

        if ($job->providerTaskId() === null) {
            return PollDecision::stop();
        }

        $result = $this->providerClient->fetchResult(
            $job->providerTaskId()->value()
        );

        $now = $this->clock->now();

        if ($result->errorCode() !== null) {
            $handling = $this->policy->handleProviderError(
                $result->errorCode(),
                $result->errorMessage()
            );

            if ($handling->shouldRetry) {
                $job->markRetrying(
                    $result->errorCode(),
                    $handling->userMessage,
                    $now
                );
                $this->repository->save($job);
                $delay = $this->providerBackoffDelay($job->attempts());
                $this->dispatcher->dispatchPoll(
                    ImageJobId::fromString($jobId),
                    $delay
                );

                return PollDecision::retry($delay);
            }

            if ($handling->status === JobStatus::BLOCKED) {
                $job->markBlocked(
                    $result->errorCode(),
                    $handling->userMessage,
                    $now
                );
            } elseif ($handling->status === JobStatus::LIMITED) {
                $job->markLimited(
                    $result->errorCode(),
                    $handling->userMessage,
                    $now
                );
            } else {
                $job->markFailed(
                    $result->errorCode(),
                    $handling->userMessage,
                    $now
                );
            }

            $this->repository->save($job);

            return PollDecision::stop();
        }

        if ($result->status() === ProviderResultStatus::PROCESSING) {
            $job->touchAttempt($now);
            $this->repository->save($job);

            if ($job->attempts() >= $this->maxAttempts()) {
                $job->markFailed(
                    null,
                    'Image generation timed out.',
                    $now
                );
                $this->repository->save($job);

                return PollDecision::stop();
            }

            $delay = $this->inProgressDelay($job->attempts());
            $this->dispatcher->dispatchPoll(
                ImageJobId::fromString($jobId),
                $delay
            );

            return PollDecision::retry($delay);
        }

        if ($result->status() === ProviderResultStatus::FAILED) {
            $job->markFailed(
                null,
                $result->errorMessage() ?? 'Image generation failed.',
                $now
            );
            $this->repository->save($job);

            return PollDecision::stop();
        }

        $imageUrls = $result->imageUrls();
        $imageBase64 = $result->imageBase64();
        $stored = null;
        $providerUrl = null;

        if (!empty($imageUrls)) {
            $providerUrl = $imageUrls[0];
            $stored = $this->storage->storeFromUrl(
                $providerUrl,
                $this->storagePrefix($jobId)
            );
        } elseif (!empty($imageBase64)) {
            $stored = $this->storage->storeFromBase64(
                $imageBase64[0],
                $this->storagePrefix($jobId),
                'png'
            );
        }

        if ($stored === null) {
            $job->markFailed(
                null,
                'No image was returned.',
                $now
            );
            $this->repository->save($job);

            return PollDecision::stop();
        }

        $job->markSuccess(
            $providerUrl,
            $stored->path(),
            $stored->url(),
            $stored->path(),
            $stored->url(),
            $now
        );

        $this->repository->save($job);

        return PollDecision::stop();
    }

    private function maxAttempts(): int
    {
        return (int) config('image_gen.polling.max_attempts', 20);
    }

    private function inProgressDelay(int $attempts): int
    {
        $delays = config('image_gen.polling.in_progress_delays', []);
        if (empty($delays)) {
            return 5;
        }

        $index = max(0, min($attempts - 1, count($delays) - 1));

        return (int) $delays[$index];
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

    private function storagePrefix(string $jobId): string
    {
        $prefix = (string) config('image_gen.storage.path_prefix');

        return trim($prefix, '/').'/'.$jobId;
    }
}
