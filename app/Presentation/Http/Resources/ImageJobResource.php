<?php

namespace App\Presentation\Http\Resources;

use App\Domain\ImageGen\Entities\ImageJob;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ImageJob $resource
 */
final class ImageJobResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id()->value(),
            'user_id' => $this->resource->userId()->value(),
            'prompt' => $this->resource->prompt()->value(),
            'size' => $this->resource->size()->toString(),
            'quality' => $this->resource->quality()->value,
            'status' => $this->resource->status()->value,
            'z_task_id' => $this->resource->providerTaskId()?->value(),
            'request_id' => $this->resource->requestId(),
            'provider_image_url' => $this->resource->providerImageUrl(),
            'stored_image_url' => $this->resource->storedImageUrl(),
            'thumb_url' => $this->resource->thumbUrl(),
            'error_code' => $this->resource->errorCode(),
            'error_message' => $this->resource->errorMessage(),
            'attempts' => $this->resource->attempts(),
            'last_attempt_at' => $this->formatDate(
                $this->resource->lastAttemptAt()
            ),
            'completed_at' => $this->formatDate(
                $this->resource->completedAt()
            ),
            'created_at' => $this->formatDate(
                $this->resource->createdAt()
            ),
            'updated_at' => $this->formatDate(
                $this->resource->updatedAt()
            ),
        ];
    }

    private function formatDate(?\DateTimeInterface $value): ?string
    {
        return $value?->format(DATE_ATOM);
    }
}
