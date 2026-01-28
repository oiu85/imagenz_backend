<?php

namespace App\Application\ImageGen\Ports;

use App\Domain\ImageGen\ValueObjects\ImageJobId;

interface ImageJobDispatcher
{
    public function dispatchStart(
        ImageJobId $jobId,
        int $delaySeconds
    ): void;

    public function dispatchPoll(
        ImageJobId $jobId,
        int $delaySeconds
    ): void;
}
