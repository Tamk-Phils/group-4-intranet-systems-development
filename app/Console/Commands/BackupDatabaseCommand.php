<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'teamboard:backup {--format=auto : Backup format (auto, sql, json)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a timestamped TeamBoard database backup (PostgreSQL pg_dump or portable JSON snapshot).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $timestamp = now()->format('Ymd_His');
        $driver = (string) config('database.default');
        $format = (string) $this->option('format');

        if ($format === 'sql' || ($format === 'auto' && $driver === 'pgsql')) {
            $sqlPath = storage_path("app/private/backups/teamboard_{$timestamp}.sql");
            if (! is_dir(dirname($sqlPath))) {
                mkdir(dirname($sqlPath), 0755, true);
            }

            if ($this->runPgDump($sqlPath)) {
                $this->info("PostgreSQL backup saved to {$sqlPath}");
                Log::channel('teamboard')->info('Database SQL backup created', ['path' => $sqlPath]);

                return self::SUCCESS;
            }

            if ($format === 'sql') {
                $this->error('pg_dump failed or database connection details are incomplete.');

                return self::FAILURE;
            }
        }

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'driver' => $driver,
            'departments' => Department::query()->get()->toArray(),
            'users' => User::query()->get(['id', 'name', 'email', 'role', 'department_id', 'job_title', 'phone', 'office_location', 'is_active', 'created_at'])->toArray(),
            'announcements' => Announcement::query()->get()->toArray(),
            'announcement_comments' => AnnouncementComment::query()->get()->toArray(),
            'documents' => Document::query()->get()->toArray(),
        ];

        $relativePath = "backups/teamboard_{$timestamp}.json";
        Storage::disk('local')->put($relativePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->info('Portable JSON backup saved to storage/app/private/'.$relativePath);
        Log::channel('teamboard')->info('Database JSON backup created', ['path' => $relativePath]);

        return self::SUCCESS;
    }

    /**
     * Attempt a native pg_dump against the configured PostgreSQL / Supabase database.
     */
    private function runPgDump(string $outputPath): bool
    {
        $config = config('database.connections.pgsql');

        if (blank($config['host'] ?? null) || blank($config['database'] ?? null) || blank($config['username'] ?? null)) {
            return false;
        }

        $process = new Process([
            'pg_dump',
            '--no-owner',
            '--no-acl',
            '-h', (string) $config['host'],
            '-p', (string) ($config['port'] ?? 5432),
            '-U', (string) $config['username'],
            '-d', (string) $config['database'],
            '-f', $outputPath,
        ], null, [
            'PGPASSWORD' => (string) ($config['password'] ?? ''),
            'PGSSLMODE' => (string) ($config['sslmode'] ?? 'require'),
        ]);

        $process->setTimeout(120);
        $process->run();

        return $process->isSuccessful();
    }
}
