<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminControlCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_employees_and_department_heads_cannot_access_admin_control_center(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $deptHead = User::factory()->departmentHead()->create();
        $pending = User::factory()->pending()->create();

        $this->actingAs($employee)->get('/admin')->assertForbidden();
        $this->actingAs($deptHead)->get('/admin')->assertForbidden();
        $this->actingAs($employee)->getJson('/admin/live')->assertForbidden();
        $this->actingAs($employee)->post("/admin/users/{$pending->id}/approve")->assertForbidden();
    }

    public function test_standard_admin_cannot_modify_super_admin_or_access_super_admin_system_settings(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        // Standard admin CAN access /admin
        $this->actingAs($admin)->get('/admin')->assertOk();

        // Standard admin CANNOT touch super_admin account or promote anyone to admin/super_admin
        $this->actingAs($admin)->patchJson("/admin/users/{$superAdmin->id}/toggle-active")->assertForbidden();
        $this->actingAs($admin)->patchJson("/admin/users/{$superAdmin->id}/role", ['role' => User::ROLE_EMPLOYEE])->assertForbidden();
        $this->actingAs($admin)->postJson("/admin/users/{$superAdmin->id}/reset-password", ['new_password' => 'Hack12345!'])->assertForbidden();
        $this->actingAs($admin)->patchJson("/admin/users/{$employee->id}/role", ['role' => User::ROLE_ADMIN])->assertForbidden();
        $this->actingAs($admin)->patchJson("/admin/users/{$employee->id}/role", ['role' => User::ROLE_SUPER_ADMIN])->assertForbidden();

        // Standard admin CANNOT modify system settings or trigger backups/cache clear
        $this->actingAs($admin)->postJson('/admin/settings', ['organization_name' => 'Test'])->assertForbidden();
        $this->actingAs($admin)->postJson('/admin/system/backup')->assertForbidden();
        $this->actingAs($admin)->postJson('/admin/system/clear-cache')->assertForbidden();
    }

    public function test_super_admin_has_unrestricted_control_over_admins_settings_and_backups(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create(['is_active' => true]);

        $this->actingAs($superAdmin)
            ->patchJson("/admin/users/{$admin->id}/toggle-active")
            ->assertOk();
        $this->assertFalse($admin->fresh()->is_active);

        $this->actingAs($superAdmin)
            ->patchJson("/admin/users/{$admin->id}/role", ['role' => User::ROLE_DEPARTMENT_HEAD])
            ->assertOk();
        $this->assertSame(User::ROLE_DEPARTMENT_HEAD, $admin->fresh()->role);

        $this->actingAs($superAdmin)
            ->postJson('/admin/settings', [
                'organization_name' => 'Foundation Polytechnic Intranet',
                'require_announcement_approval' => '0',
                'require_document_approval' => '1',
                'allow_admin_department_management' => '1',
                'allow_employee_document_uploads' => '1',
                'allow_dept_head_org_announcements' => '1',
            ])
            ->assertOk();

        $this->assertSame('Foundation Polytechnic Intranet', SystemSetting::getValue('organization_name'));
        $this->assertFalse(SystemSetting::isEnabled('require_announcement_approval'));
        $this->assertTrue(SystemSetting::isEnabled('allow_dept_head_org_announcements'));

        $this->actingAs($superAdmin)->postJson('/admin/system/backup')->assertOk();
        $this->assertCount(1, Storage::disk('local')->files('backups'));
        $this->actingAs($superAdmin)->postJson('/admin/system/clear-cache')->assertOk();
    }

    public function test_admin_can_approve_and_reject_pending_users_announcements_and_documents(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create(['email' => 'pending@teamboard.local', 'password' => 'Password123!']);
        $author = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $viewer = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $notice = Announcement::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Staff Proposal Notice',
            'visibility' => 'organization',
        ]);

        Storage::disk('local')->put('teamboard-documents/proposal.pdf', 'pdf-bytes');
        $doc = Document::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Staff Shared Proposal',
            'visibility' => 'organization',
            'storage_path' => 'teamboard-documents/proposal.pdf',
        ]);

        // Viewer cannot see pending content
        $this->actingAs($viewer)->get('/announcements')->assertDontSee('Staff Proposal Notice');
        $this->actingAs($viewer)->get('/documents')->assertDontSee('Staff Shared Proposal');
        $this->actingAs($viewer)->get(route('documents.download', $doc))->assertForbidden();

        // Admin approves user, notice, and document
        $this->actingAs($admin)->postJson("/admin/users/{$pending->id}/approve")->assertOk();
        $this->actingAs($admin)->postJson("/admin/announcements/{$notice->id}/approve")->assertOk();
        $this->actingAs($admin)->postJson("/admin/documents/{$doc->id}/approve")->assertOk();

        // Viewer sees published content
        $this->actingAs($viewer)->get('/announcements')->assertSee('Staff Proposal Notice');
        $this->actingAs($viewer)->get('/documents')->assertSee('Staff Shared Proposal');
        $this->actingAs($viewer)->get(route('documents.download', $doc))->assertOk();

        // Approved user can sign in
        $this->actingAs($admin)->post('/logout');
        $this->post('/login', ['email' => 'pending@teamboard.local', 'password' => 'Password123!'])
            ->assertRedirect(route('dashboard'));
    }
}
