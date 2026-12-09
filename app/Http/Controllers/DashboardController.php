<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Services\SupabaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the TeamBoard intranet overview dashboard.
     */
    public function index(Request $request, SupabaseService $supabase): View
    {
        $user = $request->user();

        $stats = [
            'employees_count' => User::query()->active()->count(),
            'departments_count' => Department::query()->count(),
            'announcements_count' => Announcement::query()->approved()->active()->count(),
            'documents_count' => Document::query()->visibleTo($user)->count(),
        ];

        $recentAnnouncements = Announcement::query()
            ->with(['author:id,name', 'department:id,name,code'])
            ->approved()
            ->active()
            ->pinnedFirst()
            ->take(5)
            ->get();

        $recentDocuments = Document::query()
            ->visibleTo($user)
            ->with(['uploader:id,name', 'department:id,name,code'])
            ->latest()
            ->take(5)
            ->get();

        $supabaseStatus = app()->environment('testing')
            ? ['configured' => $supabase->isConfigured(), 'reachable' => false, 'status_code' => null, 'message' => 'Test environment']
            : Cache::remember('teamboard.supabase_status', 60, fn (): array => $supabase->checkStatus());

        return view('dashboard', [
            'stats' => $stats,
            'recentAnnouncements' => $recentAnnouncements,
            'recentDocuments' => $recentDocuments,
            'supabaseMeta' => $supabase->metadata(),
            'supabaseStatus' => $supabaseStatus,
        ]);
    }
}
