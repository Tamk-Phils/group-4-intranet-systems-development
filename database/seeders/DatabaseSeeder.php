<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\StaffRequest;
use App\Models\StoreItem;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with RBAC roles, permissions, departments, and staff accounts.
     */
    public function run(): void
    {
        $this->call(RbacSeeder::class);

        $itDept = Department::query()->firstOrCreate(
            ['code' => 'IT'],
            [
                'name' => 'Information Technology',
                'description' => 'Intranet infrastructure, security, and internal software support.',
                'head_name' => 'Dr. Victor Udoh',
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

        $finDept = Department::query()->firstOrCreate(
            ['code' => 'FIN'],
            [
                'name' => 'Finance & Accounts',
                'description' => 'Budgeting, payroll administration, procurement, and internal audit.',
                'head_name' => 'Ekaette Bassey',
            ]
        );

        $acadDept = Department::query()->firstOrCreate(
            ['code' => 'ACAD'],
            [
                'name' => 'Academic Registry',
                'description' => 'Academic scheduling, faculty coordination, and student records.',
                'head_name' => 'Prof. Emeka Okafor',
            ]
        );

        $superAdmin = User::query()->firstOrCreate(
            ['email' => 'superadmin@teamboard.local'],
            [
                'employee_code' => 'EMP-0001',
                'name' => 'Super Administrator',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_SUPER_ADMIN,
                'department_id' => $itDept->id,
                'job_title' => 'Director of Intranet Systems',
                'phone' => '+237 670 000 000',
                'office_location' => 'Executive Suite - Room 301',
                'bio' => 'Platform owner overseeing security, administrator accounts, and institutional policies.',
                'hired_at' => '2022-01-10',
                'is_active' => true,
                'approval_status' => 'approved',
                'email_verified_at' => now(),
            ]
        );

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@teamboard.local'],
            [
                'employee_code' => 'EMP-0002',
                'name' => 'TeamBoard Admin',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_ADMIN,
                'department_id' => $itDept->id,
                'manager_id' => $superAdmin->id,
                'job_title' => 'Intranet Systems Administrator',
                'phone' => '+237 670 000 001',
                'office_location' => 'IT Centre - Room 101',
                'bio' => 'Lead administrator managing daily TeamBoard operations and staff accounts.',
                'hired_at' => '2023-03-15',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $opsHead = User::query()->firstOrCreate(
            ['email' => 'ops@teamboard.local'],
            [
                'employee_code' => 'EMP-0003',
                'name' => 'Daniel Ndi',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_DEPARTMENT_HEAD,
                'department_id' => $opsDept->id,
                'manager_id' => $admin->id,
                'job_title' => 'Operations Department Head',
                'phone' => '+237 670 000 003',
                'office_location' => 'Main Annex - Room 105',
                'bio' => 'Heads internal operations, facilities coordination, and departmental requests.',
                'hired_at' => '2023-06-01',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $hrHead = User::query()->firstOrCreate(
            ['email' => 'hr.head@teamboard.local'],
            [
                'employee_code' => 'EMP-0004',
                'name' => 'Grace Mbah',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_DEPARTMENT_HEAD,
                'department_id' => $hrDept->id,
                'manager_id' => $admin->id,
                'job_title' => 'HR Department Head',
                'phone' => '+237 670 000 004',
                'office_location' => 'Admin Block - Room 201',
                'bio' => 'Heads Human Resources and approves HR departmental workflows.',
                'hired_at' => '2023-07-12',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $employee = User::query()->firstOrCreate(
            ['email' => 'employee@teamboard.local'],
            [
                'employee_code' => 'EMP-0005',
                'name' => 'Claudine Fomba',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $hrDept->id,
                'manager_id' => $hrHead->id,
                'job_title' => 'HR Coordinator',
                'phone' => '+237 670 000 002',
                'office_location' => 'Admin Block - Room 204',
                'bio' => 'Coordinates internal staff onboarding and handbook updates.',
                'hired_at' => '2024-02-19',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $finHead = User::query()->firstOrCreate(
            ['email' => 'ekaette.bassey@teamboard.local'],
            [
                'employee_code' => 'EMP-0006',
                'name' => 'Ekaette Bassey',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_DEPARTMENT_HEAD,
                'department_id' => $finDept->id,
                'manager_id' => $superAdmin->id,
                'job_title' => 'Finance Department Head',
                'phone' => '+234 803 410 1006',
                'office_location' => 'Finance Wing - Room 102',
                'bio' => 'Leads institutional budgeting, payroll operations, and audit compliance.',
                'hired_at' => '2023-04-18',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $acadHead = User::query()->firstOrCreate(
            ['email' => 'emeka.okafor@teamboard.local'],
            [
                'employee_code' => 'EMP-0007',
                'name' => 'Prof. Emeka Okafor',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_DEPARTMENT_HEAD,
                'department_id' => $acadDept->id,
                'manager_id' => $superAdmin->id,
                'job_title' => 'Academic Registrar',
                'phone' => '+234 803 410 1007',
                'office_location' => 'Senate Building - Room 210',
                'bio' => 'Coordinates academic calendars, faculty timetables, and registry policy.',
                'hired_at' => '2022-09-05',
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        $additionalEmployees = [
            [
                'email' => 'samuel.ekpo@teamboard.local',
                'employee_code' => 'EMP-0008',
                'name' => 'Samuel Ekpo',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $itDept->id,
                'manager_id' => $admin->id,
                'job_title' => 'Network & Systems Engineer',
                'phone' => '+234 803 410 1008',
                'office_location' => 'IT Centre - Room 104',
                'bio' => 'Maintains campus network switches, servers, and intranet uptime.',
                'hired_at' => '2024-01-15',
            ],
            [
                'email' => 'miriam.udom@teamboard.local',
                'employee_code' => 'EMP-0009',
                'name' => 'Miriam Udom',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $itDept->id,
                'manager_id' => $admin->id,
                'job_title' => 'Helpdesk & Support Analyst',
                'phone' => '+234 803 410 1009',
                'office_location' => 'IT Centre - Desk 3',
                'bio' => 'Provides frontline IT support and device provisioning for staff.',
                'hired_at' => '2024-05-08',
            ],
            [
                'email' => 'tunde.adeyemi@teamboard.local',
                'employee_code' => 'EMP-0010',
                'name' => 'Tunde Adeyemi',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $hrDept->id,
                'manager_id' => $hrHead->id,
                'job_title' => 'Talent & Welfare Officer',
                'phone' => '+234 803 410 1010',
                'office_location' => 'Admin Block - Room 207',
                'bio' => 'Supports staff training programs, leave records, and welfare.',
                'hired_at' => '2024-03-22',
            ],
            [
                'email' => 'nsikak.essien@teamboard.local',
                'employee_code' => 'EMP-0011',
                'name' => 'Nsikak Essien',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $opsDept->id,
                'manager_id' => $opsHead->id,
                'job_title' => 'Facilities & Logistics Officer',
                'phone' => '+234 803 410 1011',
                'office_location' => 'Main Annex - Room 108',
                'bio' => 'Coordinates lecture hall readiness, equipment logistics, and maintenance.',
                'hired_at' => '2023-11-11',
            ],
            [
                'email' => 'blessing.inyang@teamboard.local',
                'employee_code' => 'EMP-0012',
                'name' => 'Blessing Inyang',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $opsDept->id,
                'manager_id' => $opsHead->id,
                'job_title' => 'Procurement Coordinator',
                'phone' => '+234 803 410 1012',
                'office_location' => 'Main Annex - Room 110',
                'bio' => 'Handles internal supply requisitions and vendor coordination.',
                'hired_at' => '2024-07-01',
            ],
            [
                'email' => 'chinedu.eze@teamboard.local',
                'employee_code' => 'EMP-0013',
                'name' => 'Chinedu Eze',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $finDept->id,
                'manager_id' => $finHead->id,
                'job_title' => 'Payroll & Accounts Officer',
                'phone' => '+234 803 410 1013',
                'office_location' => 'Finance Wing - Room 105',
                'bio' => 'Processes monthly staff payroll and expense reimbursements.',
                'hired_at' => '2023-08-29',
            ],
            [
                'email' => 'esther.akpan@teamboard.local',
                'employee_code' => 'EMP-0014',
                'name' => 'Esther Akpan',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $finDept->id,
                'manager_id' => $finHead->id,
                'job_title' => 'Internal Audit Analyst',
                'phone' => '+234 803 410 1014',
                'office_location' => 'Finance Wing - Room 107',
                'bio' => 'Audits departmental expenditures and financial compliance documents.',
                'hired_at' => '2024-04-14',
            ],
            [
                'email' => 'iniobong.udoh@teamboard.local',
                'employee_code' => 'EMP-0015',
                'name' => 'Iniobong Udoh',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $acadDept->id,
                'manager_id' => $acadHead->id,
                'job_title' => 'Examinations & Records Officer',
                'phone' => '+234 803 410 1015',
                'office_location' => 'Senate Building - Room 214',
                'bio' => 'Maintains examination schedules and academic transcript records.',
                'hired_at' => '2024-02-05',
            ],
            [
                'email' => 'fatima.bello@teamboard.local',
                'employee_code' => 'EMP-0016',
                'name' => 'Fatima Bello',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $acadDept->id,
                'manager_id' => $acadHead->id,
                'job_title' => 'Faculty Liaison Coordinator',
                'phone' => '+234 803 410 1016',
                'office_location' => 'Senate Building - Room 216',
                'bio' => 'Coordinates departmental timetables and faculty communications.',
                'hired_at' => '2024-09-09',
            ],
        ];

        foreach ($additionalEmployees as $empData) {
            User::query()->firstOrCreate(
                ['email' => $empData['email']],
                array_merge($empData, [
                    'password' => Hash::make('Password123!'),
                    'is_active' => true,
                    'approval_status' => 'approved',
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                    'email_verified_at' => now(),
                ])
            );
        }

        // Link departments to their Department Head user accounts
        $itDept->update(['head_user_id' => $superAdmin->id, 'head_name' => $superAdmin->name]);
        $hrDept->update(['head_user_id' => $hrHead->id, 'head_name' => $hrHead->name]);
        $opsDept->update(['head_user_id' => $opsHead->id, 'head_name' => $opsHead->name]);
        $finDept->update(['head_user_id' => $finHead->id, 'head_name' => $finHead->name]);
        $acadDept->update(['head_user_id' => $acadHead->id, 'head_name' => $acadHead->name]);

        if (Announcement::query()->count() === 0) {
            Announcement::query()->create([
                'user_id' => $superAdmin->id,
                'department_id' => null,
                'title' => 'Welcome to TeamBoard Intranet Portal',
                'category' => 'general',
                'visibility' => 'organization',
                'status' => 'published',
                'body' => 'TeamBoard is now live! Use the Employee Directory to locate colleagues, check the Notice Board for department updates, submit internal requests, and access authorized documents.',
                'is_pinned' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
                'published_at' => now(),
            ]);

            Announcement::query()->create([
                'user_id' => $hrHead->id,
                'department_id' => $hrDept->id,
                'title' => 'HR Department Onboarding Review Schedule',
                'category' => 'policy',
                'visibility' => 'department',
                'status' => 'published',
                'body' => 'HR team members should verify all onboarding checklists before Friday at 15:00.',
                'is_pinned' => false,
                'approval_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'published_at' => now()->subHours(2),
            ]);
        }

        if (Document::query()->count() === 0) {
            $sampleContent = "TeamBoard Acceptable Use & Security Policy\n\n1. Never share intranet credentials.\n2. Report suspicious activity to IT Security.\n3. Respect document classification and department boundaries.\n";
            $samplePath = 'teamboard-documents/acceptable-use-policy.txt';
            Storage::disk('local')->put($samplePath, $sampleContent);

            Document::query()->create([
                'user_id' => $admin->id,
                'department_id' => $itDept->id,
                'title' => 'Intranet Acceptable Use Policy',
                'description' => 'Baseline security and acceptable-use guidelines for all staff.',
                'category' => 'policy',
                'visibility' => 'organization',
                'original_filename' => 'acceptable-use-policy.txt',
                'storage_path' => $samplePath,
                'mime_type' => 'text/plain',
                'file_size' => strlen($sampleContent),
                'download_count' => 0,
                'is_public_to_staff' => true,
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
            ]);
        }

        if (StaffRequest::query()->count() === 0) {
            StaffRequest::query()->create([
                'user_id' => $employee->id,
                'department_id' => $hrDept->id,
                'type' => 'equipment',
                'subject' => 'External Monitor Request for Onboarding Desk',
                'description' => 'Requesting an additional 24-inch monitor for staff onboarding intake sessions.',
                'status' => 'pending',
                'assigned_to' => $hrHead->id,
            ]);
        }

        $storeCatalog = [
            [
                'sku' => 'TB-HW-101',
                'name' => 'USB-C Multiport Docking Hub',
                'category' => 'Hardware',
                'description' => 'Gigabit Ethernet, dual HDMI 4K, and 100W pass-through charging dock for workstation desks.',
                'price_cents' => 25000,
                'stock' => 18,
                'department_id' => $itDept->id,
            ],
            [
                'sku' => 'TB-SEC-204',
                'name' => 'Hardware FIDO2 Security Key',
                'category' => 'Accessories',
                'description' => 'USB-C / NFC multi-factor authentication hardware token for administrator accounts.',
                'price_cents' => 20000,
                'stock' => 25,
                'department_id' => $itDept->id,
            ],
            [
                'sku' => 'TB-APP-301',
                'name' => 'Foundation Poly Branded Staff Polo',
                'category' => 'Apparel',
                'description' => 'Breathable navy cotton polo embroidered with the Foundation Polytechnic TeamBoard crest.',
                'price_cents' => 12000,
                'stock' => 40,
                'department_id' => $hrDept->id,
            ],
            [
                'sku' => 'TB-STN-402',
                'name' => 'A4 Paper & Stationery Bundle (5 Reams)',
                'category' => 'Stationery',
                'description' => 'Departmental office paper bundle with whiteboard markers and archival folders.',
                'price_cents' => 15000,
                'stock' => 30,
                'department_id' => $opsDept->id,
            ],
            [
                'sku' => 'TB-SW-501',
                'name' => 'Annual Productivity Suite Seat License',
                'category' => 'Software',
                'description' => '12-month institutional seat allocation for cloud collaboration and PDF editing.',
                'price_cents' => 35000,
                'stock' => 50,
                'department_id' => $finDept->id,
            ],
            [
                'sku' => 'TB-KIT-601',
                'name' => 'New Hire Onboarding Welcome Kit',
                'category' => 'Accessories',
                'description' => 'Lanyard badge holder, hardbound institutional notebook, steel flask, and quick-start guide.',
                'price_cents' => 18000,
                'stock' => 22,
                'department_id' => $acadDept->id,
            ],
        ];

        foreach ($storeCatalog as $catalogItem) {
            StoreItem::query()->updateOrCreate(
                ['sku' => $catalogItem['sku']],
                array_merge($catalogItem, [
                    'is_active' => true,
                    'created_by' => $superAdmin->id,
                ])
            );
        }
    }
}
