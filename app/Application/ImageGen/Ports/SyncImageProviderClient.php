<?php

namespace App\Application\ImageGen\Ports;

use App\Application\ImageGen\DTO\ProviderResult;

interface SyncImageProviderClient
{
    public function generateImage(
        string $prompt,
        string $size,
        string $userId
    ): ProviderResult;
}
