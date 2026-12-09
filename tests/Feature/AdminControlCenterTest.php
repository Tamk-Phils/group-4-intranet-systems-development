<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminControlCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_users_cannot_access_admin_control_center_or_actions(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $pending = User::factory()->pending()->create();

        $this->actingAs($employee)->get('/admin')->assertForbidden();
        $this->actingAs($employee)->getJson('/admin/live')->assertForbidden();
        $this->actingAs($employee)->post("/admin/users/{$pending->id}/approve")->assertForbidden();
        $this->actingAs($employee)->post('/admin/system/backup')->assertForbidden();
    }

    public function test_admin_can_view_control_center_and_poll_live_snapshot(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->pending()->create(['name' => 'Waiting Staff']);
        Announcement::factory()->pending()->create(['title' => 'Pending Notice']);
        Document::factory()->pending()->create(['title' => 'Pending File']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Admin Control Center')
            ->assertSee('Waiting Staff')
            ->assertSee('Pending Notice')
            ->assertSee('Pending File');

        $this->actingAs($admin)
            ->getJson('/admin/live')
            ->assertOk()
            ->assertJsonPath('counts.pending_users', 1)
            ->assertJsonPath('counts.pending_announcements', 1)
            ->assertJsonPath('counts.pending_documents', 1)
            ->assertJsonPath('counts.total_pending', 3);
    }

    public function test_admin_approval_enables_pending_user_to_sign_in_and_rejection_blocks_login(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create([
            'email' => 'pending@teamboard.local',
            'password' => 'Password123!',
        ]);
        $declined = User::factory()->pending()->create([
            'email' => 'declined@teamboard.local',
            'password' => 'Password123!',
        ]);

        // Pending cannot sign in
        $this->post('/login', [
            'email' => 'pending@teamboard.local',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin approves via real-time JSON endpoint
        $this->actingAs($admin)
            ->postJson("/admin/users/{$pending->id}/approve")
            ->assertOk()
            ->assertJsonPath('snapshot.counts.pending_users', 1);

        $this->assertTrue($pending->fresh()->is_active);
        $this->assertSame('approved', $pending->fresh()->approval_status);

        // Admin declines second registration
        $this->actingAs($admin)
            ->postJson("/admin/users/{$declined->id}/reject")
            ->assertOk()
            ->assertJsonPath('snapshot.counts.pending_users', 0);

        $this->assertSame('rejected', $declined->fresh()->approval_status);

        // Log out admin, then approved user can sign in while declined cannot
        $this->actingAs($admin)->post('/logout');

        $this->post('/login', [
            'email' => 'pending@teamboard.local',
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($pending->fresh());

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'declined@teamboard.local',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_can_manage_roles_suspend_accounts_and_reset_passwords(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['role' => 'employee', 'is_active' => true]);

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$staff->id}/role", ['role' => 'manager'])
            ->assertOk();
        $this->assertSame('manager', $staff->fresh()->role);

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$staff->id}/toggle-active")
            ->assertOk();
        $this->assertFalse($staff->fresh()->is_active);

        $this->actingAs($admin)
            ->postJson("/admin/users/{$staff->id}/reset-password", ['new_password' => 'ResetPass99!'])
            ->assertOk();

        // Activate again and sign in with the reset password
        $this->actingAs($admin)
            ->patchJson("/admin/users/{$staff->id}/toggle-active")
            ->assertOk();

        $this->actingAs($admin)->post('/logout');

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'ResetPass99!',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_admin_can_approve_employee_announcements_and_documents_for_other_staff(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $author = User::factory()->create(['role' => 'employee']);
        $viewer = User::factory()->create(['role' => 'employee']);

        $notice = Announcement::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Staff Proposal Notice',
        ]);

        Storage::disk('local')->put('teamboard-documents/proposal.pdf', 'pdf-bytes');
        $doc = Document::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Staff Shared Proposal',
            'storage_path' => 'teamboard-documents/proposal.pdf',
            'is_public_to_staff' => true,
        ]);

        // Viewer cannot see pending content yet
        $this->actingAs($viewer)->get('/announcements')->assertDontSee('Staff Proposal Notice');
        $this->actingAs($viewer)->get('/documents')->assertDontSee('Staff Shared Proposal');
        $this->actingAs($viewer)->get(route('documents.download', $doc))->assertForbidden();

        // Admin approves both in real time
        $this->actingAs($admin)->postJson("/admin/announcements/{$notice->id}/approve")->assertOk();
        $this->actingAs($admin)->postJson("/admin/documents/{$doc->id}/approve")->assertOk();

        // Viewer can now see and download both
        $this->actingAs($viewer)->get('/announcements')->assertSee('Staff Proposal Notice');
        $this->actingAs($viewer)->get('/documents')->assertSee('Staff Shared Proposal');
        $this->actingAs($viewer)->get(route('documents.download', $doc))->assertOk();
    }

    public function test_admin_can_create_backup_and_clear_cache_from_control_center(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/admin/system/backup')
            ->assertOk()
            ->assertJsonStructure(['message', 'snapshot' => ['backups']]);

        $this->assertCount(1, Storage::disk('local')->files('backups'));

        $this->actingAs($admin)
            ->postJson('/admin/system/clear-cache')
            ->assertOk();
    }
}
