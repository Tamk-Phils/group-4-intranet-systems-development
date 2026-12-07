<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_post_announcement_and_xss_is_escaped(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/announcements', [
                'title' => 'Security Notice <script>alert(1)</script>',
                'category' => 'it',
                'body' => 'Please review <b>policy</b> <script>alert("xss")</script>',
            ])
            ->assertRedirect();

        $announcement = Announcement::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_comments_can_be_posted_via_json_ajax_endpoint(): void
    {
        $user = User::factory()->create();
        $announcement = Announcement::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('announcements.comments.store', $announcement), [
                'body' => 'Acknowledged, thank you!',
            ]);

        $response->assertCreated()
            ->assertJsonPath('comment.body', 'Acknowledged, thank you!');

        $this->assertDatabaseHas('announcement_comments', [
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
            'body' => 'Acknowledged, thank you!',
        ]);
    }

    public function test_employee_cannot_delete_another_employees_announcement(): void
    {
        $author = User::factory()->create(['role' => 'employee']);
        $other = User::factory()->create(['role' => 'employee']);
        $announcement = Announcement::factory()->create(['user_id' => $author->id]);

        $this->actingAs($other)
            ->delete(route('announcements.destroy', $announcement))
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id]);
    }
}
