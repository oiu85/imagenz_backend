<?php

namespace App\Domain\ImageGen\Repositories;

use App\Domain\ImageGen\Entities\ImageJob;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\PaginatedResult;
use App\Domain\ImageGen\ValueObjects\UserId;

interface ImageJobRepository
{
    public function save(ImageJob $job): void;

    public function find(ImageJobId $id): ?ImageJob;

    public function findByIdempotencyKey(
        UserId $userId,
        string $idempotencyKey
    ): ?ImageJob;

    public function paginateByUser(
        UserId $userId,
        int $page,
        int $perPage
    ): PaginatedResult;

    public function countActiveByUser(UserId $userId): int;

    public function delete(ImageJobId $id): void;
}
