<?php

namespace App\Domain\ImageGen\ValueObjects;

final class ImageSize
{
    public function __construct(
        private readonly int $width,
        private readonly int $height
    ) {
        if ($width <= 0 || $height <= 0) {
            throw new \InvalidArgumentException('Image size must be positive.');
        }
    }

    public static function fromString(string $size): self
    {
        $parts = explode('x', strtolower(trim($size)));
        if (count($parts) !== 2) {
            throw new \InvalidArgumentException('Invalid size format.');
        }

        $width = (int) $parts[0];
        $height = (int) $parts[1];

        return new self($width, $height);
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }

    public function toString(): string
    {
        return $this->width.'x'.$this->height;
    }

    public function pixels(): int
    {
        return $this->width * $this->height;
    }
}
