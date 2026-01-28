<?php

namespace App\Infrastructure\ImageGen\Queue;

use App\Application\ImageGen\Ports\ImageJobDispatcher;
use App\Domain\ImageGen\ValueObjects\ImageJobId;

final class LaravelImageJobDispatcher implements ImageJobDispatcher
{
    public function dispatchStart(
        ImageJobId $jobId,
        int $delaySeconds
    ): void {
        $job = new StartImageGenerationJob($jobId->value());
        if ($delaySeconds > 0) {
            $job->delay(now()->addSeconds($delaySeconds));
        }

        dispatch($job);
    }

    public function dispatchPoll(
        ImageJobId $jobId,
        int $delaySeconds
    ): void {
        $job = new PollImageResultJob($jobId->value());
        if ($delaySeconds > 0) {
            $job->delay(now()->addSeconds($delaySeconds));
        }

        dispatch($job);
    }
}
