<?php

use App\Http\Controllers\StaffRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/requests', [StaffRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [StaffRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [StaffRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{staffRequest}', [StaffRequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{staffRequest}/approve', [StaffRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{staffRequest}/reject', [StaffRequestController::class, 'reject'])->name('requests.reject');
    Route::post('/requests/{staffRequest}/forward', [StaffRequestController::class, 'forward'])->name('requests.forward');
});
