<?php

namespace Database\Factories;

use App\Infrastructure\ImageGen\Persistence\ImageJobRecord;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ImageJobRecordFactory extends Factory
{
    protected $model = ImageJobRecord::class;

    public function definition(): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'user_id' => Str::uuid()->toString(),
            'prompt' => $this->faker->sentence(6),
            'size' => '1024x1024',
            'quality' => 'hd',
            'status' => 'success',
            'z_task_id' => Str::uuid()->toString(),
            'request_id' => Str::uuid()->toString(),
            'provider_image_url' => $this->faker->imageUrl(),
            'stored_image_path' => 'image-jobs/test.png',
            'stored_image_url' => $this->faker->imageUrl(),
            'thumb_path' => 'image-jobs/test.png',
            'thumb_url' => $this->faker->imageUrl(),
            'error_code' => null,
            'error_message' => null,
            'attempts' => 1,
            'last_attempt_at' => now(),
            'completed_at' => now(),
            'idempotency_key' => null,
        ];
    }
}
