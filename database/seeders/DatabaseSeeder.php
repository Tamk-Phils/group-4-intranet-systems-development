<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with core TeamBoard starter data.
     */
    public function run(): void
    {
        $itDept = Department::query()->firstOrCreate(
            ['code' => 'IT'],
            [
                'name' => 'Information Technology',
                'description' => 'Intranet infrastructure, security, and internal software support.',
                'head_name' => 'Admin Lead',
            ]
        );

        $hrDept = Department::query()->firstOrCreate(
            ['code' => 'HR'],
            [
                'name' => 'Human Resources',
                'description' => 'Staff onboarding, policies, and employee relations.',
                'head_name' => 'Grace Mbah',
            ]
        );

        $opsDept = Department::query()->firstOrCreate(
            ['code' => 'OPS'],
            [
                'name' => 'Operations',
                'description' => 'Facilities, scheduling, and day-to-day business operations.',
                'head_name' => 'Daniel Ndi',
            ]
        );

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@teamboard.local'],
            [
                'name' => 'TeamBoard Admin',
                'password' => Hash::make('Password123!'),
                'role' => 'admin',
                'department_id' => $itDept->id,
                'job_title' => 'Intranet Systems Administrator',
                'phone' => '+237 670 000 001',
                'office_location' => 'IT Centre - Room 101',
                'bio' => 'Lead administrator managing the TeamBoard internal portal and Supabase database.',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $employee = User::query()->firstOrCreate(
            ['email' => 'employee@teamboard.local'],
            [
                'name' => 'Claudine Fomba',
                'password' => Hash::make('Password123!'),
                'role' => 'employee',
                'department_id' => $hrDept->id,
                'job_title' => 'HR Coordinator',
                'phone' => '+237 670 000 002',
                'office_location' => 'Admin Block - Room 204',
                'bio' => 'Coordinates internal staff onboarding and handbook updates.',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'ops@teamboard.local'],
            [
                'name' => 'Daniel Ndi',
                'password' => Hash::make('Password123!'),
                'role' => 'manager',
                'department_id' => $opsDept->id,
                'job_title' => 'Operations Manager',
                'phone' => '+237 670 000 003',
                'office_location' => 'Main Annex - Room 105',
                'bio' => 'Oversees internal operations and facilities coordination.',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (Announcement::query()->count() === 0) {
            Announcement::query()->create([
                'user_id' => $admin->id,
                'department_id' => null,
                'title' => 'Welcome to TeamBoard Intranet Portal',
                'category' => 'general',
                'body' => 'TeamBoard is now live! Use the Employee Directory to locate colleagues, check the Notice Board for department updates, and download official policies from Shared Documents.',
                'is_pinned' => true,
                'published_at' => now(),
            ]);

            Announcement::query()->create([
                'user_id' => $employee->id,
                'department_id' => $hrDept->id,
                'title' => 'Updated Employee Onboarding Checklist',
                'category' => 'policy',
                'body' => 'All new hires should review the updated intranet acceptable-use policy in the Shared Documents section within their first week.',
                'is_pinned' => false,
                'published_at' => now()->subHours(2),
            ]);
        }

        if (Document::query()->count() === 0) {
            $sampleContent = "TeamBoard Acceptable Use & Security Policy\n\n1. Never share intranet credentials.\n2. Report suspicious activity to IT Security.\n3. Verify document classification before sharing externally.\n";
            $samplePath = 'teamboard-documents/acceptable-use-policy.txt';
            Storage::disk('local')->put($samplePath, $sampleContent);

            Document::query()->create([
                'user_id' => $admin->id,
                'department_id' => $itDept->id,
                'title' => 'Intranet Acceptable Use Policy',
                'description' => 'Baseline security and acceptable-use guidelines for all staff.',
                'category' => 'policy',
                'original_filename' => 'acceptable-use-policy.txt',
                'storage_path' => $samplePath,
                'mime_type' => 'text/plain',
                'file_size' => strlen($sampleContent),
                'download_count' => 0,
                'is_public_to_staff' => true,
            ]);
        }
    }
}
