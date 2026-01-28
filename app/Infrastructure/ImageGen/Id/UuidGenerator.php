<?php

namespace App\Infrastructure\ImageGen\Id;

use App\Application\ImageGen\Ports\IdGenerator;
use Illuminate\Support\Str;

final class UuidGenerator implements IdGenerator
{
    public function uuid(): string
    {
        return Str::uuid()->toString();
    }
}
