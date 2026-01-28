<?php

namespace App\Application\ImageGen\UseCases;

use App\Application\ImageGen\DTO\ListImageJobsInput;
use App\Application\ImageGen\DTO\ListImageJobsResult;
use App\Domain\ImageGen\Repositories\ImageJobRepository;
use App\Domain\ImageGen\ValueObjects\UserId;

final class ListImageJobs
{
    public function __construct(private readonly ImageJobRepository $repository)
    {
    }

    public function handle(ListImageJobsInput $input): ListImageJobsResult
    {
        $page = $this->repository->paginateByUser(
            UserId::fromString($input->userId),
            $input->page,
            $input->perPage
        );

        return new ListImageJobsResult($page);
    }
}
