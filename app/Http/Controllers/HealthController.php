<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Document;
use App\Models\StoreOrder;
use App\Models\User;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class HealthController extends Controller
{
    /**
     * Return machine-readable system health, latency, and dependency diagnostics.
     */
    public function check(SupabaseService $supabase): JsonResponse
    {
        $report = $this->collectDiagnostics($supabase);
        $httpStatus = $report['healthy'] ? 200 : 503;

        return response()->json($report, $httpStatus);
    }

    /**
     * Render the administrator performance & system health monitoring dashboard.
     */
    public function dashboard(SupabaseService $supabase): View
    {
        $diagnostics = $this->collectDiagnostics($supabase);

        $metrics = [
            'active_users' => User::query()->active()->count(),
            'published_notices' => Announcement::query()->approved()->active()->count(),
            'approved_documents' => Document::query()->where('approval_status', 'approved')->count(),
            'store_orders' => StoreOrder::query()->count(),
            'audit_events_24h' => ActivityLog::query()->where('created_at', '>=', now()->subDay())->count(),
        ];

        return view('monitoring.index', [
            'diagnostics' => $diagnostics,
            'metrics' => $metrics,
        ]);
    }

    /**
     * Collect database, cache, filesystem, and Supabase telemetry.
     *
     * @return array<string, mixed>
     */
    public function collectDiagnostics(SupabaseService $supabase): array
    {
        $dbHealthy = false;
        $dbLatencyMs = null;

        try {
            $startedAt = hrtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((hrtime(true) - $startedAt) / 1_000_000, 2);
            $dbHealthy = true;
        } catch (Throwable) {
            $dbHealthy = false;
        }

        $cacheHealthy = false;
        try {
            $cacheKey = 'teamboard.health.probe';
            Cache::put($cacheKey, 'ok', 10);
            $cacheHealthy = Cache::get($cacheKey) === 'ok';
        } catch (Throwable) {
            $cacheHealthy = false;
        }

        $storageHealthy = false;
        try {
            $probePath = 'health-probe.tmp';
            Storage::disk('local')->put($probePath, 'ok');
            $storageHealthy = Storage::disk('local')->exists($probePath);
            Storage::disk('local')->delete($probePath);
        } catch (Throwable) {
            $storageHealthy = false;
        }

        $supabaseStatus = app()->environment('testing')
            ? ['configured' => $supabase->isConfigured(), 'reachable' => false, 'message' => 'Test environment']
            : $supabase->checkStatus();

        $healthy = $dbHealthy && $cacheHealthy && $storageHealthy;

        return [
            'status' => $healthy ? 'healthy' : 'degraded',
            'healthy' => $healthy,
            'timestamp' => now()->toIso8601String(),
            'app' => [
                'name' => config('app.name'),
                'env' => app()->environment(),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ],
            'checks' => [
                'database' => [
                    'ok' => $dbHealthy,
                    'driver' => config('database.default'),
                    'latency_ms' => $dbLatencyMs,
                ],
                'cache' => [
                    'ok' => $cacheHealthy,
                    'store' => config('cache.default'),
                ],
                'storage' => [
                    'ok' => $storageHealthy,
                    'disk' => 'local',
                ],
                'supabase' => $supabaseStatus,
            ],
        ];
    }
}
