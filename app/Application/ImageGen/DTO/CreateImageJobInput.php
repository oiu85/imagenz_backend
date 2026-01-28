<?php

namespace App\Application\ImageGen\DTO;

final class CreateImageJobInput
{
    public function __construct(
        public readonly string $userId,
        public readonly string $prompt,
        public readonly string $size,
        public readonly ?string $quality,
        public readonly ?string $idempotencyKey
    ) {
    }
}
