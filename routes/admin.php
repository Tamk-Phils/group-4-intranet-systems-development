<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(['auth', 'role:super_admin,admin'])->group(function (): void {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/live', [AdminController::class, 'live'])->name('admin.live');

    Route::post('/users/{user}/approve', [AdminController::class, 'approveUser'])->name('admin.users.approve');
    Route::post('/users/{user}/reject', [AdminController::class, 'rejectUser'])->name('admin.users.reject');
    Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('admin.users.role');
    Route::patch('/users/{user}/toggle-active', [AdminController::class, 'toggleUserActive'])->name('admin.users.toggle-active');
    Route::post('/users/{user}/reset-password', [AdminController::class, 'resetUserPassword'])->name('admin.users.reset-password');

    Route::post('/announcements/{announcement}/approve', [AdminController::class, 'approveAnnouncement'])->name('admin.announcements.approve');
    Route::post('/announcements/{announcement}/reject', [AdminController::class, 'rejectAnnouncement'])->name('admin.announcements.reject');

    Route::post('/documents/{document}/approve', [AdminController::class, 'approveDocument'])->name('admin.documents.approve');
    Route::post('/documents/{document}/reject', [AdminController::class, 'rejectDocument'])->name('admin.documents.reject');

    Route::middleware('role:super_admin')->group(function (): void {
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('admin.settings.update');
        Route::post('/system/backup', [AdminController::class, 'runBackup'])->name('admin.system.backup');
        Route::get('/system/backups/{filename}', [AdminController::class, 'downloadBackup'])->name('admin.system.backup.download');
        Route::post('/system/clear-cache', [AdminController::class, 'clearCache'])->name('admin.system.clear-cache');
    });
});
