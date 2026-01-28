<?php

namespace Tests\Feature;

use App\Infrastructure\ImageGen\Persistence\ImageJobRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImageJobListTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_jobs_for_user_only(): void
    {
        ImageJobRecord::factory()->count(2)->create([
            'user_id' => 'user-111111',
        ]);
        ImageJobRecord::factory()->count(1)->create([
            'user_id' => 'user-222222',
        ]);

        $response = $this->getJson('/api/v1/image-jobs?user_id=user-111111');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.total', 2);
    }
}
