<?php

namespace App\Domain\ImageGen\ValueObjects;

final class ImageJobId
{
    public function __construct(private readonly string $value)
    {
        if ($value === '') {
            throw new \InvalidArgumentException('Image job id is required.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }
}
