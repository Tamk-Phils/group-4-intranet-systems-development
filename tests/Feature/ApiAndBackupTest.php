<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiAndBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_endpoints_require_authentication_and_return_json_resources(): void
    {
        $this->getJson('/api/v1/employees')->assertUnauthorized();
        $this->getJson('/api/v1/announcements')->assertUnauthorized();
        $this->getJson('/api/v1/documents')->assertUnauthorized();

        $user = User::factory()->create();
        Announcement::factory()->create(['user_id' => $user->id]);
        Document::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->getJson('/api/v1/employees')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'role']]]);

        $this->actingAs($user)
            ->getJson('/api/v1/announcements')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'title', 'category', 'body']]]);

        $this->actingAs($user)
            ->getJson('/api/v1/documents')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'title', 'original_filename', 'formatted_size']]]);
    }

    public function test_database_backup_command_creates_portable_json_snapshot(): void
    {
        Storage::fake('local');
        User::factory()->create();

        $this->artisan('teamboard:backup --format=json')
            ->assertSuccessful();

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);
    }
}
