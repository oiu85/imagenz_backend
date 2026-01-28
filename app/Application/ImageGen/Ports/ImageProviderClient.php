<?php

namespace App\Application\ImageGen\Ports;

use App\Application\ImageGen\DTO\ProviderCreateResponse;
use App\Application\ImageGen\DTO\ProviderResult;

interface ImageProviderClient
{
    public function createImage(
        string $prompt,
        string $size,
        string $quality,
        string $userId
    ): ProviderCreateResponse;

    public function fetchResult(string $taskId): ProviderResult;
}
