<?php

namespace Tests\Feature;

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
                'file' => $file,
            ])
            ->assertRedirect(route('documents.index'));

        $document = Document::query()->firstOrFail();
        Storage::disk('local')->assertExists($document->storage_path);

        $this->actingAs($user)
            ->get(route('documents.download', $document))
            ->assertOk();

        $this->assertSame(1, $document->fresh()->download_count);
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
                'file' => $malicious,
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Document::query()->count());
    }

    public function test_uploader_or_admin_can_delete_document_while_others_cannot(): void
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
            ->delete(route('documents.destroy', $document))
            ->assertForbidden();

        $this->actingAs($uploader)
            ->delete(route('documents.destroy', $document))
            ->assertRedirect(route('documents.index'));

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing('teamboard-documents/test.txt');
    }
}
