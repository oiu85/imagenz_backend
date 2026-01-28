<?php

namespace App\Domain\ImageGen\ValueObjects;

enum Quality: string
{
    case HD = 'hd';

    public static function fromString(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::HD;
        }

        return match (strtolower($value)) {
            'hd' => self::HD,
            default => throw new \InvalidArgumentException(
                'Unsupported quality value.'
            ),
        };
    }
}
