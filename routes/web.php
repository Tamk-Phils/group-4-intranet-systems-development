<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : response()->view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

require __DIR__.'/employees.php';
require __DIR__.'/announcements.php';
require __DIR__.'/documents.php';
require __DIR__.'/requests.php';
require __DIR__.'/store.php';
require __DIR__.'/notifications.php';
require __DIR__.'/admin.php';

if (file_exists(__DIR__.'/pages.php')) {
    require __DIR__.'/pages.php';
}

if (file_exists(__DIR__.'/monitoring.php')) {
    require __DIR__.'/monitoring.php';
}
