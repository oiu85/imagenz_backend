<?php

namespace App\Infrastructure\ImageGen\Persistence;

use App\Domain\ImageGen\Entities\ImageJob;
use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\ImageSize;
use App\Domain\ImageGen\ValueObjects\JobStatus;
use App\Domain\ImageGen\ValueObjects\PromptText;
use App\Domain\ImageGen\ValueObjects\ProviderTaskId;
use App\Domain\ImageGen\ValueObjects\Quality;
use App\Domain\ImageGen\ValueObjects\UserId;
use DateTimeImmutable;

final class ImageJobMapper
{
    public static function toEntity(ImageJobRecord $record): ImageJob
    {
        $entity = new ImageJob(
            ImageJobId::fromString($record->id),
            UserId::fromString($record->user_id),
            PromptText::fromString($record->prompt),
            ImageSize::fromString($record->size),
            Quality::fromString($record->quality),
            JobStatus::from($record->status),
            self::toImmutable($record->created_at),
            self::toImmutable($record->updated_at)
        );

        $entity->setProviderTaskId(
            $record->z_task_id ? ProviderTaskId::fromString($record->z_task_id) : null
        );
        $entity->setRequestId($record->request_id);
        $entity->setProviderImageUrl($record->provider_image_url);
        $entity->setStoredUrls(
            $record->stored_image_path,
            $record->stored_image_url,
            $record->thumb_path,
            $record->thumb_url
        );
        $entity->setError($record->error_code, $record->error_message);
        $entity->setAttempts((int) $record->attempts);
        $entity->setLastAttemptAt(
            self::nullableImmutable($record->last_attempt_at)
        );
        $entity->setCompletedAt(
            self::nullableImmutable($record->completed_at)
        );
        $entity->setIdempotencyKey($record->idempotency_key);

        return $entity;
    }

    public static function fillRecord(
        ImageJob $entity,
        ImageJobRecord $record
    ): ImageJobRecord {
        $record->id = $entity->id()->value();
        $record->user_id = $entity->userId()->value();
        $record->prompt = $entity->prompt()->value();
        $record->size = $entity->size()->toString();
        $record->quality = $entity->quality()->value;
        $record->status = $entity->status()->value;
        $record->z_task_id = $entity->providerTaskId()?->value();
        $record->request_id = $entity->requestId();
        $record->provider_image_url = $entity->providerImageUrl();
        $record->stored_image_path = $entity->storedImagePath();
        $record->stored_image_url = $entity->storedImageUrl();
        $record->thumb_path = $entity->thumbPath();
        $record->thumb_url = $entity->thumbUrl();
        $record->error_code = $entity->errorCode();
        $record->error_message = $entity->errorMessage();
        $record->attempts = $entity->attempts();
        $record->last_attempt_at = $entity->lastAttemptAt();
        $record->completed_at = $entity->completedAt();
        $record->idempotency_key = $entity->idempotencyKey();
        $record->created_at = $entity->createdAt();
        $record->updated_at = $entity->updatedAt();

        return $record;
    }

    private static function toImmutable($value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        return DateTimeImmutable::createFromMutable($value);
    }

    private static function nullableImmutable($value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        return self::toImmutable($value);
    }
}
