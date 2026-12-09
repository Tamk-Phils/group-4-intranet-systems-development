<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'employee',
            'department_id' => $validated['department_id'] ?? null,
            'job_title' => $validated['job_title'] ?? 'Staff Member',
            'is_active' => false,
            'approval_status' => 'pending',
        ]);

        Log::channel('teamboard')->info('New employee registration awaiting admin approval', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return redirect()->route('login')
            ->with('status', 'Registration submitted! An administrator must approve your account before you can sign in.');
    }
}
