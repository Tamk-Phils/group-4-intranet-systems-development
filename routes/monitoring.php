<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'check'])->name('health.check');

Route::middleware(['auth', 'role:super_admin,admin'])->group(function (): void {
    Route::get('/monitoring', [HealthController::class, 'dashboard'])->name('monitoring.index');
});
