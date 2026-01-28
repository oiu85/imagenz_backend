<?php

namespace App\Infrastructure\ImageGen\Queue;

use App\Application\ImageGen\UseCases\PollImageJobResult;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class PollImageResultJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly string $jobId)
    {
    }

    public function handle(PollImageJobResult $useCase): void
    {
        $useCase->handle($this->jobId);
    }
}
