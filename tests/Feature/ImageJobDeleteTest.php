<?php

namespace Tests\Feature;

use App\Infrastructure\ImageGen\Persistence\ImageJobRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImageJobDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_job_for_user(): void
    {
        $job = ImageJobRecord::factory()->create([
            'user_id' => 'user-333333',
        ]);

        $response = $this->deleteJson(
            '/api/v1/image-jobs/'.$job->id.'?user_id=user-333333'
        );

        $response->assertStatus(200);
        $this->assertSoftDeleted('image_jobs', [
            'id' => $job->id,
        ]);
    }
}
