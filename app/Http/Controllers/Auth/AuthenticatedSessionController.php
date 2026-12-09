<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the intranet login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $candidate = User::query()->where('email', $credentials['email'])->first();

        if ($candidate !== null && Hash::check($credentials['password'], $candidate->password)) {
            if ($candidate->approval_status === 'pending') {
                return back()
                    ->withErrors(['email' => 'Your account is awaiting administrator approval.'])
                    ->onlyInput('email');
            }

            if ($candidate->approval_status === 'rejected') {
                return back()
                    ->withErrors(['email' => 'Your registration request was declined by an administrator.'])
                    ->onlyInput('email');
            }
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
            'approval_status' => 'approved',
        ], $request->boolean('remember'))) {
            Log::channel('teamboard')->warning('Failed intranet login attempt', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
            ]);

            return back()
                ->withErrors(['email' => 'Invalid credentials or inactive employee account.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();
        if ($user !== null) {
            $user->forceFill(['last_login_at' => now()])->save();
            ActivityLogger::record($user, 'auth.login', "{$user->name} signed in to TeamBoard.", $user);
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            ActivityLogger::record($user, 'auth.logout', "{$user->name} signed out of TeamBoard.", $user);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out safely.');
    }
}
