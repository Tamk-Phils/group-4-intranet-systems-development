<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\StaffRequest;
use App\Models\User;
use App\Services\SupabaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Render a role-specific dashboard tailored to the authenticated user's authority.
     */
    public function index(Request $request, SupabaseService $supabase): View
    {
        $user = $request->user();

        $supabaseStatus = app()->environment('testing')
            ? ['configured' => $supabase->isConfigured(), 'reachable' => false, 'status_code' => null, 'message' => 'Test environment']
            : Cache::remember('teamboard.supabase_status', 60, fn (): array => $supabase->checkStatus());

        $shared = [
            'user' => $user,
            'supabaseMeta' => $supabase->metadata(),
            'supabaseStatus' => $supabaseStatus,
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
        ];

        return match ($user->role) {
            User::ROLE_SUPER_ADMIN => $this->superAdminDashboard($user, $shared),
            User::ROLE_ADMIN => $this->adminDashboard($user, $shared),
            User::ROLE_DEPARTMENT_HEAD => $this->departmentHeadDashboard($user, $shared),
            default => $this->employeeDashboard($user, $shared),
        };
    }

    /**
     * Super Administrator platform-wide analytics & governance dashboard.
     *
     * @param  array<string, mixed>  $shared
     */
    private function superAdminDashboard(User $user, array $shared): View
    {
        return view('dashboards.super-admin', array_merge($shared, [
            'stats' => [
                'employees_count' => User::query()->active()->count(),
                'admins_count' => User::query()->active()->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->count(),
                'departments_count' => Department::query()->count(),
                'announcements_count' => Announcement::query()->approved()->active()->count(),
                'documents_count' => Document::query()->where('approval_status', 'approved')->count(),
                'pending_requests_count' => StaffRequest::query()->whereIn('status', ['pending', 'forwarded'])->count(),
                'pending_approvals_count' => User::query()->pendingApproval()->count()
                    + Announcement::query()->where('approval_status', 'pending')->count()
                    + Document::query()->where('approval_status', 'pending')->count(),
            ],
            'recentActivities' => ActivityLog::query()->with('actor:id,name,role')->latest('created_at')->take(8)->get(),
            'recentLogins' => User::query()->whereNotNull('last_login_at')->orderByDesc('last_login_at')->take(5)->get(['id', 'name', 'role', 'last_login_at']),
            'recentAnnouncements' => Announcement::query()->with(['author:id,name', 'department:id,code'])->approved()->active()->pinnedFirst()->take(4)->get(),
        ]));
    }

    /**
     * Standard Administrator operations dashboard.
     *
     * @param  array<string, mixed>  $shared
     */
    private function adminDashboard(User $user, array $shared): View
    {
        return view('dashboards.admin', array_merge($shared, [
            'stats' => [
                'employees_count' => User::query()->active()->count(),
                'departments_count' => Department::query()->count(),
                'announcements_count' => Announcement::query()->approved()->active()->count(),
                'documents_count' => Document::query()->where('approval_status', 'approved')->count(),
                'pending_requests_count' => StaffRequest::query()->whereIn('status', ['pending', 'forwarded'])->count(),
            ],
            'departments' => Department::query()->with('headUser:id,name')->withCount('employees')->orderBy('name')->get(),
            'pendingRequests' => StaffRequest::query()->with(['requester:id,name', 'department:id,code'])->whereIn('status', ['pending', 'forwarded'])->latest()->take(5)->get(),
            'recentAnnouncements' => Announcement::query()->with(['author:id,name', 'department:id,code'])->approved()->active()->pinnedFirst()->take(5)->get(),
            'recentDocuments' => Document::query()->visibleTo($user)->with(['uploader:id,name', 'department:id,code'])->latest()->take(5)->get(),
        ]));
    }

    /**
     * Department Head scoped management dashboard.
     *
     * @param  array<string, mixed>  $shared
     */
    private function departmentHeadDashboard(User $user, array $shared): View
    {
        $deptIds = $user->managedDepartmentIds();

        return view('dashboards.department-head', array_merge($shared, [
            'departments' => Department::query()->whereIn('id', $deptIds)->get(),
            'stats' => [
                'dept_employees_count' => User::query()->active()->whereIn('department_id', $deptIds)->count(),
                'dept_announcements_count' => Announcement::query()->visibleTo($user)->whereIn('department_id', $deptIds)->active()->count(),
                'dept_pending_requests_count' => StaffRequest::query()->visibleTo($user)->whereIn('status', ['pending', 'in_review'])->count(),
                'dept_documents_count' => Document::query()->visibleTo($user)->whereIn('department_id', $deptIds)->count(),
            ],
            'deptAnnouncements' => Announcement::query()->visibleTo($user)->with(['author:id,name', 'department:id,code'])->active()->pinnedFirst()->take(5)->get(),
            'deptRequests' => StaffRequest::query()->visibleTo($user)->with(['requester:id,name', 'department:id,code'])->latest()->take(5)->get(),
            'deptDocuments' => Document::query()->visibleTo($user)->with(['uploader:id,name', 'department:id,code'])->latest()->take(5)->get(),
            'deptActivities' => ActivityLog::query()->visibleTo($user)->with('actor:id,name')->latest('created_at')->take(6)->get(),
        ]));
    }

    /**
     * Standard Employee personal workspace dashboard.
     *
     * @param  array<string, mixed>  $shared
     */
    private function employeeDashboard(User $user, array $shared): View
    {
        return view('dashboards.employee', array_merge($shared, [
            'orgAnnouncements' => Announcement::query()
                ->with(['author:id,name'])
                ->approved()
                ->active()
                ->where('visibility', 'organization')
                ->pinnedFirst()
                ->take(4)
                ->get(),
            'deptAnnouncements' => Announcement::query()
                ->visibleTo($user)
                ->with(['author:id,name', 'department:id,code'])
                ->approved()
                ->active()
                ->whereIn('visibility', ['department', 'private'])
                ->pinnedFirst()
                ->take(4)
                ->get(),
            'availableDocuments' => Document::query()
                ->visibleTo($user)
                ->with(['uploader:id,name', 'department:id,code'])
                ->latest()
                ->take(5)
                ->get(),
            'myRequests' => StaffRequest::query()
                ->where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get(),
            'recentNotifications' => $user->notifications()->take(5)->get(),
        ]));
    }
}
