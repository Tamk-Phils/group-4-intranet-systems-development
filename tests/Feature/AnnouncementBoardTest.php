<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_cannot_publish_announcements_while_admin_posts_with_xss_escaped(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($employee)->get('/announcements/create')->assertForbidden();
        $this->actingAs($employee)->post('/announcements', [
            'title' => 'Unauthorized Broadcast',
            'category' => 'general',
            'visibility' => 'organization',
            'body' => 'Should be rejected.',
        ])->assertForbidden();

        $this->actingAs($admin)
            ->post('/announcements', [
                'title' => 'Security Notice <script>alert(1)</script>',
                'category' => 'it',
                'visibility' => 'organization',
                'body' => 'Please review <b>policy</b> <script>alert("xss")</script>',
            ])
            ->assertRedirect();

        $announcement = Announcement::query()->firstOrFail();

        $this->actingAs($employee)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_announcement_visibility_tiers_enforce_organization_department_and_private_rules(): void
    {
        $it = Department::factory()->create(['code' => 'IT']);
        $hr = Department::factory()->create(['code' => 'HR']);

        $admin = User::factory()->admin()->create(['department_id' => $it->id]);
        $hrHead = User::factory()->departmentHead()->create(['department_id' => $hr->id]);
        $hrStaff = User::factory()->create(['department_id' => $hr->id, 'role' => User::ROLE_EMPLOYEE]);
        $itStaff = User::factory()->create(['department_id' => $it->id, 'role' => User::ROLE_EMPLOYEE]);

        // Disable approval requirement so dept head notice publishes directly for visibility check
        SystemSetting::setValue('require_announcement_approval', '0');

        // Dept Head cannot publish org-wide or for another department
        $this->actingAs($hrHead)->post('/announcements', [
            'title' => 'Org Attempt',
            'category' => 'general',
            'visibility' => 'organization',
            'body' => 'Not allowed',
        ])->assertForbidden();

        $this->actingAs($hrHead)->post('/announcements', [
            'title' => 'Wrong Dept Attempt',
            'category' => 'general',
            'visibility' => 'department',
            'department_id' => $it->id,
            'body' => 'Not allowed',
        ])->assertForbidden();

        // Dept Head publishes for HR department
        $this->actingAs($hrHead)->post('/announcements', [
            'title' => 'HR Departmental Briefing',
            'category' => 'policy',
            'visibility' => 'department',
            'department_id' => $hr->id,
            'body' => 'Only for HR staff.',
        ])->assertRedirect();

        $hrNotice = Announcement::query()->where('title', 'HR Departmental Briefing')->firstOrFail();

        // Private targeted announcement for IT staff only
        $this->actingAs($admin)->post('/announcements', [
            'title' => 'Private Security Alert',
            'category' => 'urgent',
            'visibility' => 'private',
            'recipient_ids' => [$itStaff->id],
            'body' => 'Targeted message for IT staff.',
        ])->assertRedirect();

        $privateNotice = Announcement::query()->where('title', 'Private Security Alert')->firstOrFail();

        // HR staff sees HR briefing, NOT Private Security Alert
        $this->actingAs($hrStaff)->get('/announcements')
            ->assertOk()
            ->assertSee('HR Departmental Briefing')
            ->assertDontSee('Private Security Alert');
        $this->actingAs($hrStaff)->get(route('announcements.show', $privateNotice))->assertForbidden();

        // IT staff sees Private Security Alert, NOT HR briefing
        $this->actingAs($itStaff)->get('/announcements')
            ->assertOk()
            ->assertSee('Private Security Alert')
            ->assertDontSee('HR Departmental Briefing');
        $this->actingAs($itStaff)->get(route('announcements.show', $hrNotice))->assertForbidden();
    }

    public function test_comments_can_be_posted_via_json_ajax_and_deleted_by_author(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $announcement = Announcement::factory()->create(['visibility' => 'organization']);

        $response = $this->actingAs($user)
            ->postJson(route('announcements.comments.store', $announcement), [
                'body' => 'Acknowledged, thank you!',
            ]);

        $response->assertCreated()
            ->assertJsonPath('comment.body', 'Acknowledged, thank you!');

        $commentId = $response->json('comment.id');

        $this->actingAs($user)
            ->delete(route('announcements.comments.destroy', [$announcement, $commentId]))
            ->assertRedirect(route('announcements.show', $announcement));

        $this->assertDatabaseMissing('announcement_comments', ['id' => $commentId]);
    }

    public function test_department_head_cannot_edit_or_delete_other_users_announcements(): void
    {
        $hr = Department::factory()->create();
        $hrHead = User::factory()->departmentHead()->create(['department_id' => $hr->id]);
        $admin = User::factory()->admin()->create();
        $announcement = Announcement::factory()->create(['user_id' => $admin->id, 'department_id' => $hr->id]);

        $this->actingAs($hrHead)
            ->delete(route('announcements.destroy', $announcement))
            ->assertForbidden();

        $this->actingAs($hrHead)
            ->patch(route('announcements.pin', $announcement))
            ->assertRedirect();

        $this->assertTrue($announcement->fresh()->is_pinned);
    }
}
