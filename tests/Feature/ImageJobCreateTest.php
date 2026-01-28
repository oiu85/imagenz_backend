<?php

namespace Tests\Feature;

use App\Infrastructure\ImageGen\Queue\StartImageGenerationJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class ImageJobCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_image_job_and_dispatches_queue(): void
    {
        Bus::fake();

        $payload = [
            'user_id' => 'user-123456',
            'prompt' => 'A calm mountain sunrise',
            'size' => '1024x1024',
            'quality' => 'hd',
        ];

        $response = $this->postJson('/api/v1/image-jobs', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('status', 'queued');

        Bus::assertDispatched(StartImageGenerationJob::class);
        $this->assertDatabaseHas('image_jobs', [
            'user_id' => 'user-123456',
            'size' => '1024x1024',
        ]);
    }

    public function test_rejects_invalid_size(): void
    {
        $payload = [
            'user_id' => 'user-123456',
            'prompt' => 'A calm mountain sunrise',
            'size' => '800x800',
            'quality' => 'hd',
        ];

        $response = $this->postJson('/api/v1/image-jobs', $payload);

        $response->assertStatus(422);
    }
}
