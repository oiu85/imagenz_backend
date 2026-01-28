<?php

namespace App\Application\ImageGen\DTO;

final class ListImageJobsInput
{
    public function __construct(
        public readonly string $userId,
        public readonly int $page,
        public readonly int $perPage
    ) {
    }
}
