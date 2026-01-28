<?php

namespace App\Application\ImageGen\DTO;

final class StoredImage
{
    public function __construct(
        private readonly string $path,
        private readonly string $url
    ) {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function url(): string
    {
        return $this->url;
    }
}
