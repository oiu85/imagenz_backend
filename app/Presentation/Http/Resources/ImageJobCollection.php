<?php

namespace App\Presentation\Http\Resources;

use App\Domain\ImageGen\ValueObjects\PaginatedResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ImageJobCollection extends JsonResource
{
    public function __construct(private readonly PaginatedResult $page)
    {
        parent::__construct($page);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = array_map(
            fn ($job) => (new ImageJobResource($job))->toArray($request),
            $this->page->items()
        );

        return [
            'data' => $data,
            'meta' => [
                'total' => $this->page->total(),
                'per_page' => $this->page->perPage(),
                'current_page' => $this->page->currentPage(),
                'last_page' => $this->page->lastPage(),
            ],
        ];
    }
}
