<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Document;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_upload_when_permitted_and_download_own_document(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('staff-handbook.pdf', 120, 'application/pdf');

        $this->actingAs($user)
            ->post('/documents', [
                'title' => 'Staff Handbook 2026',
                'category' => 'handbook',
                'description' => 'Official employee handbook.',
                'visibility' => 'organization',
                'file' => $file,
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::query()->firstOrFail();
        Storage::disk('local')->assertExists($document->storage_path);

        $this->actingAs($user)->get(route('documents.preview', $document))->assertOk();
        $this->actingAs($user)->get(route('documents.download', $document))->assertOk();
        $this->assertSame(1, $document->fresh()->download_count);

        // When employee uploads are disabled by Super Admin, employee gets 403
        SystemSetting::setValue('allow_employee_document_uploads', '0');
        $this->actingAs($user)
            ->post('/documents', [
                'title' => 'Blocked Upload',
                'category' => 'other',
                'visibility' => 'organization',
                'file' => UploadedFile::fake()->create('note.pdf', 20, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_all_four_document_visibility_levels_are_strictly_enforced(): void
    {
        Storage::fake('local');
        $it = Department::factory()->create(['code' => 'IT']);
        $hr = Department::factory()->create(['code' => 'HR']);

        $admin = User::factory()->admin()->create(['department_id' => $it->id]);
        $hrStaff = User::factory()->create(['department_id' => $hr->id, 'role' => User::ROLE_EMPLOYEE]);
        $itStaff = User::factory()->create(['department_id' => $it->id, 'role' => User::ROLE_EMPLOYEE]);

        Storage::disk('local')->put('teamboard-documents/org.pdf', 'org');
        $orgDoc = Document::factory()->create([
            'user_id' => $admin->id,
            'department_id' => $it->id,
            'title' => 'Org-Wide IT Policy',
            'visibility' => 'organization',
            'storage_path' => 'teamboard-documents/org.pdf',
        ]);

        Storage::disk('local')->put('teamboard-documents/hr.pdf', 'hr');
        $deptDoc = Document::factory()->create([
            'user_id' => $admin->id,
            'department_id' => $hr->id,
            'title' => 'HR Only Payroll',
            'visibility' => 'department',
            'is_public_to_staff' => false,
            'storage_path' => 'teamboard-documents/hr.pdf',
        ]);

        Storage::disk('local')->put('teamboard-documents/selected.pdf', 'sel');
        $selectedDoc = Document::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Selected Staff Contract',
            'visibility' => 'selected_users',
            'is_public_to_staff' => false,
            'storage_path' => 'teamboard-documents/selected.pdf',
        ]);
        $selectedDoc->allowedUsers()->attach($itStaff->id);

        Storage::disk('local')->put('teamboard-documents/admins.pdf', 'adm');
        $adminsDoc = Document::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Admins Confidential Audit',
            'visibility' => 'admins_only',
            'is_public_to_staff' => false,
            'storage_path' => 'teamboard-documents/admins.pdf',
        ]);

        // HR Staff sees Org-Wide + HR Only, NOT Selected or Admins Only
        $this->actingAs($hrStaff)->get('/documents')
            ->assertOk()
            ->assertSee('Org-Wide IT Policy')
            ->assertSee('HR Only Payroll')
            ->assertDontSee('Selected Staff Contract')
            ->assertDontSee('Admins Confidential Audit');

        $this->actingAs($hrStaff)->get(route('documents.download', $orgDoc))->assertOk();
        $this->actingAs($hrStaff)->get(route('documents.download', $deptDoc))->assertOk();
        $this->actingAs($hrStaff)->get(route('documents.download', $selectedDoc))->assertForbidden();
        $this->actingAs($hrStaff)->get(route('documents.download', $adminsDoc))->assertForbidden();

        // IT Staff sees Org-Wide + Selected, NOT HR Only or Admins Only
        $this->actingAs($itStaff)->get(route('documents.download', $selectedDoc))->assertOk();
        $this->actingAs($itStaff)->get(route('documents.download', $deptDoc))->assertForbidden();
        $this->actingAs($itStaff)->get(route('documents.download', $adminsDoc))->assertForbidden();

        // Admin sees and downloads everything
        $this->actingAs($admin)->get(route('documents.download', $adminsDoc))->assertOk();
    }

    public function test_executable_or_php_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $malicious = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $this->actingAs($user)
            ->post('/documents', [
                'title' => 'Malicious Script',
                'category' => 'other',
                'visibility' => 'organization',
                'file' => $malicious,
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Document::query()->count());
    }

    public function test_uploader_or_admin_can_edit_and_delete_document_while_others_cannot(): void
    {
        Storage::fake('local');
        $uploader = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $other = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        Storage::disk('local')->put('teamboard-documents/test.txt', 'hello');
        $document = Document::factory()->create([
            'user_id' => $uploader->id,
            'storage_path' => 'teamboard-documents/test.txt',
        ]);

        $this->actingAs($other)->get(route('documents.edit', $document))->assertForbidden();

        $this->actingAs($uploader)
            ->put(route('documents.update', $document), [
                'title' => 'Updated Policy Title',
                'category' => 'policy',
                'visibility' => 'selected_users',
                'allowed_user_ids' => [$uploader->id],
            ])
            ->assertRedirect(route('documents.index'));

        $this->assertSame('Updated Policy Title', $document->fresh()->title);
        $this->assertSame('selected_users', $document->fresh()->visibility);

        $this->actingAs($other)->delete(route('documents.destroy', $document))->assertForbidden();

        $this->actingAs($uploader)
            ->delete(route('documents.destroy', $document))
            ->assertRedirect(route('documents.index'));

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing('teamboard-documents/test.txt');
    }
}
