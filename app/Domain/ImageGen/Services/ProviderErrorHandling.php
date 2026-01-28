<?php

namespace App\Domain\ImageGen\Services;

use App\Domain\ImageGen\ValueObjects\JobStatus;

final class ProviderErrorHandling
{
    public function __construct(
        public readonly JobStatus $status,
        public readonly bool $shouldRetry,
        public readonly string $userMessage
    ) {
    }
}
