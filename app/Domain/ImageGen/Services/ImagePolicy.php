<?php

namespace App\Domain\ImageGen\Services;

use App\Domain\ImageGen\ValueObjects\ImageSize;
use App\Domain\ImageGen\ValueObjects\PromptText;
use App\Domain\ImageGen\ValueObjects\JobStatus;

final class ImagePolicy
{
    public function validatePromptLength(
        PromptText $prompt,
        int $maxLength
    ): void {
        if (mb_strlen($prompt->value()) > $maxLength) {
            throw new \InvalidArgumentException(
                'Prompt is too long.'
            );
        }
    }

    public function validateSize(
        ImageSize $size,
        array $presets,
        bool $allowCustom,
        int $min,
        int $max,
        int $divisibleBy,
        int $maxPixels
    ): void {
        $sizeString = $size->toString();

        if (in_array($sizeString, $presets, true)) {
            return;
        }

        if (!$allowCustom) {
            throw new \InvalidArgumentException('Size preset is required.');
        }

        if ($size->width() < $min || $size->height() < $min) {
            throw new \InvalidArgumentException('Size is below minimum.');
        }

        if ($size->width() > $max || $size->height() > $max) {
            throw new \InvalidArgumentException('Size exceeds maximum.');
        }

        if ($size->width() % $divisibleBy !== 0 ||
            $size->height() % $divisibleBy !== 0) {
            throw new \InvalidArgumentException(
                'Size must be divisible by '.$divisibleBy.'.'
            );
        }

        if ($size->pixels() > $maxPixels) {
            throw new \InvalidArgumentException('Size exceeds max pixels.');
        }
    }

    public function handleProviderError(
        ?int $errorCode,
        ?string $errorMessage
    ): ProviderErrorHandling {
        return match ($errorCode) {
            1301 => new ProviderErrorHandling(
                JobStatus::BLOCKED,
                false,
                'This prompt was blocked. Please try another prompt.'
            ),
            1304 => new ProviderErrorHandling(
                JobStatus::LIMITED,
                false,
                'Daily limit reached. Please try again later.'
            ),
            1302, 1303, 1305 => new ProviderErrorHandling(
                JobStatus::RETRYING,
                true,
                'Service is busy. Retrying shortly.'
            ),
            default => new ProviderErrorHandling(
                JobStatus::FAILED,
                false,
                $errorMessage ?? 'Image generation failed.'
            ),
        };
    }
}
