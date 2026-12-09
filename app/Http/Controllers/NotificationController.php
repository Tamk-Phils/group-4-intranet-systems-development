<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Display the authenticated user's notification center.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->paginate(20),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark a single notification as read and navigate to its target URL if set.
     */
    public function markRead(Request $request, string $notificationId): RedirectResponse|JsonResponse
    {
        /** @var DatabaseNotification $notification */
        $notification = $request->user()->notifications()->findOrFail($notificationId);
        $notification->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        $targetUrl = $notification->data['url'] ?? null;

        return filled($targetUrl)
            ? redirect($targetUrl)
            : back()->with('status', 'Notification marked as read.');
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->wantsJson()) {
            return response()->json(['unread_count' => 0]);
        }

        return back()->with('status', 'All notifications marked as read.');
    }
}
