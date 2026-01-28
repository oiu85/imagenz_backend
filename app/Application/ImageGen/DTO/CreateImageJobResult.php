<?php

namespace App\Application\ImageGen\DTO;

use App\Domain\ImageGen\Entities\ImageJob;

final class CreateImageJobResult
{
    public function __construct(private readonly ImageJob $job)
    {
    }

    public function job(): ImageJob
    {
        return $this->job;
    }
}
