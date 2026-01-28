<?php

namespace App\Application\ImageGen\DTO;

final class PollDecision
{
    public function __construct(
        private readonly bool $shouldRetry,
        private readonly int $delaySeconds
    ) {
    }

    public static function retry(int $delaySeconds): self
    {
        return new self(true, $delaySeconds);
    }

    public static function stop(): self
    {
        return new self(false, 0);
    }

    public function shouldRetry(): bool
    {
        return $this->shouldRetry;
    }

    public function delaySeconds(): int
    {
        return $this->delaySeconds;
    }
}
