<?php

namespace App\Infrastructure\ImageGen\Repositories;

use App\Domain\ImageGen\Entities\ImageJob;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\JobStatus;
use App\Domain\ImageGen\ValueObjects\PaginatedResult;
use App\Domain\ImageGen\ValueObjects\UserId;
use App\Infrastructure\ImageGen\Persistence\ImageJobMapper;
use App\Infrastructure\ImageGen\Persistence\ImageJobRecord;

final class LaravelImageJobRepository implements ImageJobRepository
{
    public function save(ImageJob $job): void
    {
        $record = ImageJobRecord::query()->find($job->id()->value());
        if ($record === null) {
            $record = new ImageJobRecord();
        }

        $record = ImageJobMapper::fillRecord($job, $record);
        $record->save();
    }

    public function find(ImageJobId $id): ?ImageJob
    {
        $record = ImageJobRecord::query()->find($id->value());
        if ($record === null) {
            return null;
        }

        return ImageJobMapper::toEntity($record);
    }

    public function findByIdempotencyKey(
        UserId $userId,
        string $idempotencyKey
    ): ?ImageJob {
        $record = ImageJobRecord::query()
            ->where('user_id', $userId->value())
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($record === null) {
            return null;
        }

        return ImageJobMapper::toEntity($record);
    }

    public function paginateByUser(
        UserId $userId,
        int $page,
        int $perPage
    ): PaginatedResult {
        $paginator = ImageJobRecord::query()
            ->where('user_id', $userId->value())
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        $items = [];
        foreach ($paginator->items() as $record) {
            $items[] = ImageJobMapper::toEntity($record);
        }

        return new PaginatedResult(
            $items,
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
            $paginator->lastPage()
        );
    }

    public function countActiveByUser(UserId $userId): int
    {
        return ImageJobRecord::query()
            ->where('user_id', $userId->value())
            ->whereIn('status', [
                JobStatus::QUEUED->value,
                JobStatus::PROCESSING->value,
                JobStatus::RETRYING->value,
            ])
            ->count();
    }

    public function delete(ImageJobId $id): void
    {
        ImageJobRecord::query()->where('id', $id->value())->delete();
    }
}
