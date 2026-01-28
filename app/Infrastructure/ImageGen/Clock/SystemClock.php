<?php

namespace App\Infrastructure\ImageGen\Clock;

use App\Application\ImageGen\Ports\Clock;
use DateTimeImmutable;

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return now()->toImmutable();
    }
}
