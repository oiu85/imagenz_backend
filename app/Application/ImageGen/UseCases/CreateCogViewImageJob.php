<?php

namespace App\Application\ImageGen\UseCases;

use App\Application\ImageGen\DTO\CreateImageJobInput;
use App\Application\ImageGen\DTO\CreateImageJobResult;
use App\Application\ImageGen\Ports\Clock;
use App\Application\ImageGen\Ports\IdGenerator;
use App\Application\ImageGen\Ports\ImageStorage;
use App\Application\ImageGen\Ports\SyncImageProviderClient;
use App\Application\ImageGen\DTO\ProviderResultStatus;
use App\Domain\ImageGen\Entities\ImageJob;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\Services\ImagePolicy;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\ImageSize;
use App\Domain\ImageGen\ValueObjects\JobStatus;
use App\Domain\ImageGen\ValueObjects\PromptText;
use App\Domain\ImageGen\ValueObjects\Quality;
use App\Domain\ImageGen\ValueObjects\UserId;

final class CreateCogViewImageJob
{
    public function __construct(
        private readonly ImageJobRepository $repository,
        private readonly ImagePolicy $policy,
        private readonly IdGenerator $idGenerator,
        private readonly Clock $clock,
        private readonly ImageStorage $storage,
        private readonly SyncImageProviderClient $providerClient
    ) {
    }

    public function handle(CreateImageJobInput $input): CreateImageJobResult
    {
        $userId = UserId::fromString($input->userId);
        $prompt = PromptText::fromString($input->prompt);
        $size = ImageSize::fromString($input->size);
        $quality = Quality::fromString($input->quality);

        $this->policy->validatePromptLength(
            $prompt,
            (int) config('image_gen.limits.max_prompt_length')
        );

        $this->policy->validateSize(
            $size,
            config('image_gen.cogview.size.presets', []),
            (bool) config('image_gen.cogview.size.allow_custom', true),
            (int) config('image_gen.cogview.size.min'),
            (int) config('image_gen.cogview.size.max'),
            (int) config('image_gen.cogview.size.divisible_by'),
            (int) config('image_gen.cogview.size.max_pixels')
        );

        if ($input->idempotencyKey !== null &&
            $input->idempotencyKey !== '') {
            $existing = $this->repository->findByIdempotencyKey(
                $userId,
                $input->idempotencyKey
            );
            if ($existing !== null) {
                return new CreateImageJobResult($existing);
            }
        }

        $activeJobs = $this->repository->countActiveByUser($userId);
        $limit = (int) config('image_gen.limits.concurrent_jobs');
        if ($activeJobs >= $limit) {
            throw new \InvalidArgumentException(
                'Too many active jobs. Please wait.'
            );
        }

        $id = ImageJobId::fromString($this->idGenerator->uuid());
        $now = $this->clock->now();

        $job = ImageJob::queued(
            $id,
            $userId,
            $prompt,
            $size,
            $quality,
            $now,
            $input->idempotencyKey
        );

        $this->repository->save($job);

        $result = $this->providerClient->generateImage(
            $prompt->value(),
            $size->toString(),
            $userId->value()
        );

        if ($result->errorCode() !== null) {
            $handling = $this->policy->handleProviderError(
                $result->errorCode(),
                $result->errorMessage()
            );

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

            return new CreateImageJobResult($job);
        }

        if ($result->status() === ProviderResultStatus::FAILED) {
            $job->markFailed(
                null,
                $result->errorMessage() ?? 'Image generation failed.',
                $now
            );
            $this->repository->save($job);

            return new CreateImageJobResult($job);
        }

        $imageUrls = $result->imageUrls();
        if (empty($imageUrls)) {
            $job->markFailed(
                null,
                'No image was returned.',
                $now
            );
            $this->repository->save($job);

            return new CreateImageJobResult($job);
        }

        $primaryUrl = $imageUrls[0];
        $stored = $this->storage->storeFromUrl(
            $primaryUrl,
            $this->storagePrefix($id->value())
        );

        $job->markSuccess(
            $primaryUrl,
            $stored->path(),
            $stored->url(),
            $stored->path(),
            $stored->url(),
            $now
        );
        $this->repository->save($job);

        return new CreateImageJobResult($job);
    }

    private function storagePrefix(string $jobId): string
    {
        $prefix = (string) config('image_gen.storage.path_prefix');

        return trim($prefix, '/').'/'.$jobId;
    }
}
