<?php

namespace App\Application\ImageGen\Ports;

use App\Application\ImageGen\DTO\StoredImage;

interface ImageStorage
{
    public function storeFromUrl(
        string $url,
        string $pathPrefix
    ): StoredImage;

    public function storeFromBase64(
        string $base64,
        string $pathPrefix,
        ?string $extension = null
    ): StoredImage;

    public function urlForPath(string $path): string;

    public function delete(string $path): void;
}
