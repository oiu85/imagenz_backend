<?php

namespace App\Application\ImageGen\UseCases;

use App\Domain\ImageGen\Entities\ImageJob;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\UserId;

final class GetImageJob
{
    public function __construct(private readonly ImageJobRepository $repository)
    {
    }

    public function handle(string $jobId, string $userId): ?ImageJob
    {
        $job = $this->repository->find(ImageJobId::fromString($jobId));
        if ($job === null) {
            return null;
        }

        if ($job->userId()->value() !== UserId::fromString($userId)->value()) {
            return null;
        }

        return $job;
    }
}
