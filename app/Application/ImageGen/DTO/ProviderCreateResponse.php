<?php

namespace App\Application\ImageGen\DTO;

final class ProviderCreateResponse
{
    public function __construct(
        private readonly string $taskId,
        private readonly ?string $requestId,
        private readonly ?int $errorCode,
        private readonly ?string $errorMessage,
        private readonly array $raw
    ) {
    }

    public function taskId(): string
    {
        return $this->taskId;
    }

    public function requestId(): ?string
    {
        return $this->requestId;
    }

    public function errorCode(): ?int
    {
        return $this->errorCode;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function raw(): array
    {
        return $this->raw;
    }
}
