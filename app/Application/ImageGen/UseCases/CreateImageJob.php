<?php

namespace App\Application\ImageGen\UseCases;

use App\Application\ImageGen\DTO\CreateImageJobInput;
use App\Application\ImageGen\DTO\CreateImageJobResult;
use App\Application\ImageGen\Ports\Clock;
use App\Application\ImageGen\Ports\IdGenerator;
use App\Application\ImageGen\Ports\ImageJobDispatcher;
use App\Domain\ImageGen\Entities\ImageJob;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\Services\ImagePolicy;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\ImageSize;
use App\Domain\ImageGen\ValueObjects\PromptText;
use App\Domain\ImageGen\ValueObjects\Quality;
use App\Domain\ImageGen\ValueObjects\UserId;

final class CreateImageJob
{
    public function __construct(
        private readonly ImageJobRepository $repository,
        private readonly ImagePolicy $policy,
        private readonly IdGenerator $idGenerator,
        private readonly Clock $clock,
        private readonly ImageJobDispatcher $dispatcher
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
            config('image_gen.size.presets', []),
            (bool) config('image_gen.size.allow_custom', true),
            (int) config('image_gen.size.min'),
            (int) config('image_gen.size.max'),
            (int) config('image_gen.size.divisible_by'),
            (int) config('image_gen.size.max_pixels')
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
        $this->dispatcher->dispatchStart($id, 0);

        return new CreateImageJobResult($job);
    }
}
