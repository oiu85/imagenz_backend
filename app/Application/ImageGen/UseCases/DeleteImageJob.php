<?php

namespace App\Application\ImageGen\UseCases;

use App\Application\ImageGen\Ports\ImageStorage;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\ValueObjects\ImageJobId;

final class DeleteImageJob
{
    public function __construct(
        private readonly ImageJobRepository $repository,
        private readonly ImageStorage $storage
    ) {
    }

    public function handle(string $jobId): void
    {
        $id = ImageJobId::fromString($jobId);
        $job = $this->repository->find($id);

        if ($job !== null &&
            (bool) config('image_gen.storage.delete_on_soft_delete', false)
        ) {
            if ($job->storedImagePath() !== null) {
                $this->storage->delete($job->storedImagePath());
            }
            if ($job->thumbPath() !== null) {
                $this->storage->delete($job->thumbPath());
            }
        }

        $this->repository->delete($id);
    }
}
