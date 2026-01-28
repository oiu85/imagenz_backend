<?php

namespace App\Application\ImageGen\DTO;

final class ProviderResult
{
    /**
     * @param array<int, string> $imageUrls
     * @param array<int, string> $imageBase64
     */
    public function __construct(
        private readonly ProviderResultStatus $status,
        private readonly array $imageUrls,
        private readonly array $imageBase64,
        private readonly ?int $errorCode,
        private readonly ?string $errorMessage,
        private readonly array $raw
    ) {
    }

    public function status(): ProviderResultStatus
    {
        return $this->status;
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        return $this->imageUrls;
    }

    /**
     * @return array<int, string>
     */
    public function imageBase64(): array
    {
        return $this->imageBase64;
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
