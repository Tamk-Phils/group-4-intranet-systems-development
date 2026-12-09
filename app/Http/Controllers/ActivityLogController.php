<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Display scoped activity logs based on the authenticated user's role.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $action = trim((string) $request->query('action', ''));

        $logs = ActivityLog::query()
            ->visibleTo($user)
            ->with(['actor:id,name,role', 'department:id,name,code'])
            ->when($action !== '', fn (Builder $q): Builder => $q->where('action', 'like', "%{$action}%"))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'actionFilter' => $action,
        ]);
    }
}
