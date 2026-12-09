<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Notifications\TeamBoardNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the employee registration form.
     */
    public function create(): View
    {
        return view('auth.register', [
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Handle an incoming employee registration request (awaits admin approval).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'job_title' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::query()->create([
            'employee_code' => 'EMP-'.str_pad((string) (User::query()->max('id') + 1001), 4, '0', STR_PAD_LEFT),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => $validated['department_id'] ?? null,
            'job_title' => $validated['job_title'] ?? 'Staff Member',
            'hired_at' => now()->toDateString(),
            'is_active' => false,
            'approval_status' => 'pending',
        ]);

        ActivityLogger::record($user, 'auth.register', "New staff registration submitted by {$user->name}.", $user);

        $admins = User::query()->active()->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new TeamBoardNotification(
                title: 'New Registration Pending Approval',
                message: "{$user->name} ({$user->email}) registered and awaits approval.",
                category: 'approval',
                url: route('admin.index'),
                actorName: $user->name,
            ));
        }

        return redirect()->route('login')
            ->with('status', 'Registration submitted! An administrator must approve your account before you can sign in.');
    }
}
