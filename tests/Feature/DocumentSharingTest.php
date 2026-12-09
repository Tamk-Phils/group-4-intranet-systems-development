<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_upload_and_download_valid_document(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('staff-handbook.pdf', 120, 'application/pdf');

        $this->actingAs($user)
            ->post('/documents', [
                'title' => 'Staff Handbook 2026',
                'category' => 'handbook',
                'description' => 'Official employee handbook.',
                'access_scope' => 'all_staff',
                'file' => $file,
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::query()->firstOrFail();
        Storage::disk('local')->assertExists($document->storage_path);

        $this->actingAs($user)
            ->get(route('documents.preview', $document))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('documents.download', $document))
            ->assertOk();

        $this->assertSame(1, $document->fresh()->download_count);
    }

    public function test_document_uploaded_for_a_department_as_all_staff_is_visible_to_other_departments(): void
    {
        Storage::fake('local');
        $it = Department::factory()->create(['name' => 'IT', 'code' => 'IT']);
        $hr = Department::factory()->create(['name' => 'HR', 'code' => 'HR']);

        $admin = User::factory()->admin()->create(['department_id' => $it->id]);
        $hrEmployee = User::factory()->create(['department_id' => $hr->id, 'role' => 'employee']);

        $file = UploadedFile::fake()->create('it-security-guide.pdf', 64, 'application/pdf');

        $this->actingAs($admin)
            ->post('/documents', [
                'title' => 'IT Acceptable Use Guide',
                'category' => 'policy',
                'department_id' => $it->id,
                'access_scope' => 'all_staff',
                'file' => $file,
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::query()->firstOrFail();

        $this->actingAs($hrEmployee)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('IT Acceptable Use Guide');

        $this->actingAs($hrEmployee)
            ->get(route('documents.download', $document))
            ->assertOk();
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
                'access_scope' => 'all_staff',
                'file' => $malicious,
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Document::query()->count());
    }

    public function test_uploader_or_admin_can_delete_and_edit_document_while_others_cannot(): void
    {
        Storage::fake('local');
        $uploader = User::factory()->create(['role' => 'employee']);
        $other = User::factory()->create(['role' => 'employee']);

        Storage::disk('local')->put('teamboard-documents/test.txt', 'hello');
        $document = Document::factory()->create([
            'user_id' => $uploader->id,
            'storage_path' => 'teamboard-documents/test.txt',
        ]);

        $this->actingAs($other)
            ->get(route('documents.edit', $document))
            ->assertForbidden();

        $this->actingAs($uploader)
            ->put(route('documents.update', $document), [
                'title' => 'Updated Policy Title',
                'category' => 'policy',
                'access_scope' => 'private',
            ])
            ->assertRedirect(route('documents.index'));

        $this->assertSame('Updated Policy Title', $document->fresh()->title);
        $this->assertFalse($document->fresh()->is_public_to_staff);

        $this->actingAs($other)
            ->delete(route('documents.destroy', $document))
            ->assertForbidden();

        $this->actingAs($uploader)
            ->delete(route('documents.destroy', $document))
            ->assertRedirect(route('documents.index'));

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing('teamboard-documents/test.txt');
    }

    public function test_department_only_and_private_visibility_restrictions_are_enforced(): void
    {
        Storage::fake('local');
        $hr = Department::factory()->create(['name' => 'HR', 'code' => 'HR']);
        $it = Department::factory()->create(['name' => 'IT', 'code' => 'IT']);

        $hrUploader = User::factory()->create(['department_id' => $hr->id, 'role' => 'employee']);
        $hrColleague = User::factory()->create(['department_id' => $hr->id, 'role' => 'employee']);
        $itStaff = User::factory()->create(['department_id' => $it->id, 'role' => 'employee']);
        $admin = User::factory()->admin()->create(['department_id' => $it->id]);

        Storage::disk('local')->put('teamboard-documents/hr-salaries.pdf', 'confidential');
        $hrRestrictedDoc = Document::factory()->create([
            'user_id' => $hrUploader->id,
            'department_id' => $hr->id,
            'title' => 'HR Confidential Payroll',
            'storage_path' => 'teamboard-documents/hr-salaries.pdf',
            'is_public_to_staff' => false,
        ]);

        Storage::disk('local')->put('teamboard-documents/private-draft.pdf', 'draft');
        $privateDoc = Document::factory()->create([
            'user_id' => $hrUploader->id,
            'department_id' => null,
            'title' => 'Uploader Private Draft',
            'storage_path' => 'teamboard-documents/private-draft.pdf',
            'is_public_to_staff' => false,
        ]);

        $this->actingAs($itStaff)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertDontSee('HR Confidential Payroll')
            ->assertDontSee('Uploader Private Draft');

        $this->actingAs($itStaff)
            ->get(route('documents.download', $hrRestrictedDoc))
            ->assertForbidden();

        $this->actingAs($itStaff)
            ->get(route('documents.preview', $hrRestrictedDoc))
            ->assertForbidden();

        $this->actingAs($hrColleague)
            ->get(route('documents.download', $hrRestrictedDoc))
            ->assertOk();

        $this->actingAs($hrColleague)
            ->get(route('documents.download', $privateDoc))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('documents.download', $privateDoc))
            ->assertOk();
    }
}
