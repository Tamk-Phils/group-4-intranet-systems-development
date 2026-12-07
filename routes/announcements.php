<?php

use App\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::resource('announcements', AnnouncementController::class);
    Route::post('/announcements/{announcement}/comments', [AnnouncementController::class, 'storeComment'])
        ->name('announcements.comments.store');
});
