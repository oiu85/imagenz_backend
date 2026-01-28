<?php

namespace Tests\Unit;

use App\Domain\ImageGen\Services\ImagePolicy;
use App\Domain\ImageGen\ValueObjects\ImageSize;
use App\Domain\ImageGen\ValueObjects\PromptText;
use PHPUnit\Framework\TestCase;

class ImagePolicyTest extends TestCase
{
    public function test_validates_prompt_length(): void
    {
        $policy = new ImagePolicy();
        $prompt = PromptText::fromString('Short prompt');

        $policy->validatePromptLength($prompt, 50);

        $this->expectException(\InvalidArgumentException::class);
        $policy->validatePromptLength($prompt, 5);
    }

    public function test_validates_size_constraints(): void
    {
        $policy = new ImagePolicy();
        $size = ImageSize::fromString('1024x1024');

        $policy->validateSize(
            $size,
            [],
            true,
            1024,
            2048,
            32,
            2 ** 22
        );

        $this->expectException(\InvalidArgumentException::class);
        $policy->validateSize(
            ImageSize::fromString('1000x1000'),
            [],
            true,
            1024,
            2048,
            32,
            2 ** 22
        );
    }
}
