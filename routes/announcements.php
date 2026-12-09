<?php

use App\Http\Controllers\AnnouncementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::resource('announcements', AnnouncementController::class);
    Route::patch('/announcements/{announcement}/pin', [AnnouncementController::class, 'togglePin'])
        ->name('announcements.pin');
    Route::patch('/announcements/{announcement}/archive', [AnnouncementController::class, 'archive'])
        ->name('announcements.archive');
    Route::get('/announcements/{announcement}/attachment', [AnnouncementController::class, 'downloadAttachment'])
        ->name('announcements.attachment');
    Route::post('/announcements/{announcement}/comments', [AnnouncementController::class, 'storeComment'])
        ->name('announcements.comments.store');
    Route::delete('/announcements/{announcement}/comments/{comment}', [AnnouncementController::class, 'destroyComment'])
        ->name('announcements.comments.destroy');
});
