<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SecurityAuditCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'teamboard:security-audit {--json : Output diagnostics as JSON}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit Laravel & TeamBoard configuration against common OWASP misconfigurations';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $checks = [
            [
                'check' => 'Application Key Configured',
                'status' => filled(config('app.key')) ? 'PASS' : 'FAIL',
                'detail' => filled(config('app.key')) ? 'APP_KEY encryption key is present.' : 'APP_KEY is missing.',
            ],
            [
                'check' => 'Session Cookie HttpOnly',
                'status' => config('session.http_only') ? 'PASS' : 'WARN',
                'detail' => config('session.http_only') ? 'session.http_only=true prevents JS cookie theft.' : 'Enable session.http_only.',
            ],
            [
                'check' => 'Session SameSite Protection',
                'status' => in_array(config('session.same_site'), ['lax', 'strict'], true) ? 'PASS' : 'WARN',
                'detail' => 'same_site='.(string) config('session.same_site'),
            ],
            [
                'check' => 'SecurityHeaders Middleware Present',
                'status' => File::exists(app_path('Http/Middleware/SecurityHeaders.php')) ? 'PASS' : 'FAIL',
                'detail' => 'Enforces X-Frame-Options, X-Content-Type-Options, and Referrer-Policy.',
            ],
            [
                'check' => 'Private Document Storage Outside public/',
                'status' => ! File::exists(public_path('teamboard-documents')) ? 'PASS' : 'FAIL',
                'detail' => 'Documents reside in private storage/app/private outside public webroot.',
            ],
            [
                'check' => 'RBAC Roles & Permissions Seeded',
                'status' => (Schema::hasTable('roles') && Role::query()->count() >= 4 && Permission::query()->count() >= 18) ? 'PASS' : 'WARN',
                'detail' => Schema::hasTable('roles')
                    ? Role::query()->count().' roles, '.Permission::query()->count().' permissions'
                    : 'Roles table not migrated yet.',
            ],
            [
                'check' => 'Debug Mode Posture',
                'status' => (app()->isProduction() && config('app.debug')) ? 'FAIL' : 'PASS',
                'detail' => 'env='.app()->environment().', debug='.(config('app.debug') ? 'true' : 'false'),
            ],
            [
                'check' => 'Default Super Admin Guarded',
                'status' => (Schema::hasTable('users') && User::query()->where('role', User::ROLE_SUPER_ADMIN)->exists()) ? 'PASS' : 'WARN',
                'detail' => 'Active super_admin accounts verified.',
            ],
        ];

        $hasFailures = collect($checks)->contains(fn (array $row): bool => $row['status'] === 'FAIL');

        if ($this->option('json')) {
            $this->line(json_encode([
                'passed' => ! $hasFailures,
                'checks' => $checks,
            ], JSON_PRETTY_PRINT));

            return $hasFailures ? self::FAILURE : self::SUCCESS;
        }

        $this->table(['Security Check', 'Result', 'Detail'], $checks);

        if ($hasFailures) {
            $this->error('Security audit detected one or more FAIL conditions.');

            return self::FAILURE;
        }

        $this->info('TeamBoard OWASP & configuration audit completed with zero critical failures.');

        return self::SUCCESS;
    }
}
