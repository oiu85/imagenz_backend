<?php

namespace App\Application\ImageGen\DTO;

use App\Domain\ImageGen\ValueObjects\PaginatedResult;

final class ListImageJobsResult
{
    public function __construct(private readonly PaginatedResult $page)
    {
    }

    public function page(): PaginatedResult
    {
        return $this->page;
    }
}
