<?php

namespace App\Domain\ImageGen\Entities;

use App\Domain\ImageGen\ValueObjects\ImageJobId;
use App\Domain\ImageGen\ValueObjects\ImageSize;
use App\Domain\ImageGen\ValueObjects\JobStatus;
use App\Domain\ImageGen\ValueObjects\PromptText;
use App\Domain\ImageGen\ValueObjects\ProviderTaskId;
use App\Domain\ImageGen\ValueObjects\Quality;
use App\Domain\ImageGen\ValueObjects\UserId;
use DateTimeImmutable;

final class ImageJob
{
    private int $attempts = 0;
    private ?ProviderTaskId $providerTaskId = null;
    private ?string $requestId = null;
    private ?string $providerImageUrl = null;
    private ?string $storedImagePath = null;
    private ?string $storedImageUrl = null;
    private ?string $thumbPath = null;
    private ?string $thumbUrl = null;
    private ?int $errorCode = null;
    private ?string $errorMessage = null;
    private ?DateTimeImmutable $lastAttemptAt = null;
    private ?DateTimeImmutable $completedAt = null;
    private ?string $idempotencyKey = null;

    public function __construct(
        private readonly ImageJobId $id,
        private readonly UserId $userId,
        private readonly PromptText $prompt,
        private readonly ImageSize $size,
        private readonly Quality $quality,
        private JobStatus $status,
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt
    ) {
    }

    public static function queued(
        ImageJobId $id,
        UserId $userId,
        PromptText $prompt,
        ImageSize $size,
        Quality $quality,
        DateTimeImmutable $now,
        ?string $idempotencyKey = null
    ): self {
        $job = new self(
            $id,
            $userId,
            $prompt,
            $size,
            $quality,
            JobStatus::QUEUED,
            $now,
            $now
        );
        $job->idempotencyKey = $idempotencyKey;

        return $job;
    }

    public function markProcessing(
        ProviderTaskId $taskId,
        ?string $requestId,
        DateTimeImmutable $now
    ): void {
        $this->providerTaskId = $taskId;
        $this->requestId = $requestId;
        $this->status = JobStatus::PROCESSING;
        $this->touchAttempt($now);
    }

    public function markRetrying(
        ?int $errorCode,
        ?string $errorMessage,
        DateTimeImmutable $now
    ): void {
        $this->status = JobStatus::RETRYING;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->touchAttempt($now);
    }

    public function markBlocked(
        ?int $errorCode,
        ?string $errorMessage,
        DateTimeImmutable $now
    ): void {
        $this->status = JobStatus::BLOCKED;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->completedAt = $now;
        $this->touchUpdatedAt($now);
    }

    public function markLimited(
        ?int $errorCode,
        ?string $errorMessage,
        DateTimeImmutable $now
    ): void {
        $this->status = JobStatus::LIMITED;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->completedAt = $now;
        $this->touchUpdatedAt($now);
    }

    public function markFailed(
        ?int $errorCode,
        ?string $errorMessage,
        DateTimeImmutable $now
    ): void {
        $this->status = JobStatus::FAILED;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->completedAt = $now;
        $this->touchUpdatedAt($now);
    }

    public function markSuccess(
        ?string $providerUrl,
        string $storedPath,
        string $storedUrl,
        string $thumbPath,
        string $thumbUrl,
        DateTimeImmutable $now
    ): void {
        $this->status = JobStatus::SUCCESS;
        $this->providerImageUrl = $providerUrl;
        $this->storedImagePath = $storedPath;
        $this->storedImageUrl = $storedUrl;
        $this->thumbPath = $thumbPath;
        $this->thumbUrl = $thumbUrl;
        $this->completedAt = $now;
        $this->touchUpdatedAt($now);
    }

    public function touchAttempt(DateTimeImmutable $now): void
    {
        $this->attempts += 1;
        $this->lastAttemptAt = $now;
        $this->touchUpdatedAt($now);
    }

    public function setProviderImageUrl(?string $url): void
    {
        $this->providerImageUrl = $url;
    }

    public function setStoredUrls(
        ?string $path,
        ?string $url,
        ?string $thumbPath,
        ?string $thumbUrl
    ): void {
        $this->storedImagePath = $path;
        $this->storedImageUrl = $url;
        $this->thumbPath = $thumbPath;
        $this->thumbUrl = $thumbUrl;
    }

    public function setStatus(JobStatus $status, DateTimeImmutable $now): void
    {
        $this->status = $status;
        $this->touchUpdatedAt($now);
    }

    public function setError(?int $code, ?string $message): void
    {
        $this->errorCode = $code;
        $this->errorMessage = $message;
    }

    public function setIdempotencyKey(?string $key): void
    {
        $this->idempotencyKey = $key;
    }

    public function setProviderTaskId(?ProviderTaskId $taskId): void
    {
        $this->providerTaskId = $taskId;
    }

    public function setRequestId(?string $requestId): void
    {
        $this->requestId = $requestId;
    }

    public function setAttempts(int $attempts): void
    {
        $this->attempts = $attempts;
    }

    public function setLastAttemptAt(?DateTimeImmutable $value): void
    {
        $this->lastAttemptAt = $value;
    }

    public function setCompletedAt(?DateTimeImmutable $value): void
    {
        $this->completedAt = $value;
    }

    public function setCreatedAt(DateTimeImmutable $value): void
    {
        $this->createdAt = $value;
    }

    public function setUpdatedAt(DateTimeImmutable $value): void
    {
        $this->updatedAt = $value;
    }

    public function id(): ImageJobId
    {
        return $this->id;
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function prompt(): PromptText
    {
        return $this->prompt;
    }

    public function size(): ImageSize
    {
        return $this->size;
    }

    public function quality(): Quality
    {
        return $this->quality;
    }

    public function status(): JobStatus
    {
        return $this->status;
    }

    public function providerTaskId(): ?ProviderTaskId
    {
        return $this->providerTaskId;
    }

    public function requestId(): ?string
    {
        return $this->requestId;
    }

    public function providerImageUrl(): ?string
    {
        return $this->providerImageUrl;
    }

    public function storedImagePath(): ?string
    {
        return $this->storedImagePath;
    }

    public function storedImageUrl(): ?string
    {
        return $this->storedImageUrl;
    }

    public function thumbPath(): ?string
    {
        return $this->thumbPath;
    }

    public function thumbUrl(): ?string
    {
        return $this->thumbUrl;
    }

    public function errorCode(): ?int
    {
        return $this->errorCode;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function lastAttemptAt(): ?DateTimeImmutable
    {
        return $this->lastAttemptAt;
    }

    public function completedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function idempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }

    private function touchUpdatedAt(DateTimeImmutable $now): void
    {
        $this->updatedAt = $now;
    }
}
