<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Immediately revoke access if an authenticated user has been deactivated or is unapproved.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authenticated = $request->user();

        if ($authenticated !== null) {
            $freshUser = $authenticated->fresh();

            if ($freshUser === null || ! $freshUser->is_active || $freshUser->approval_status !== 'approved') {
                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json([
                        'message' => 'Your account has been deactivated or is awaiting approval.',
                    ], 403);
                }

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Your account has been deactivated or is awaiting administrator approval.']);
            }
        }

        return $next($request);
    }
}
