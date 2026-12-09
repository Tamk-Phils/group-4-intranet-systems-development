<?php

use App\Http\Controllers\Api\V1\TeamBoardApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['web', 'auth'])->group(function (): void {
    Route::get('/employees', [TeamBoardApiController::class, 'employees'])->name('api.v1.employees');
    Route::get('/announcements', [TeamBoardApiController::class, 'announcements'])->name('api.v1.announcements');
    Route::get('/documents', [TeamBoardApiController::class, 'documents'])->name('api.v1.documents');
    Route::get('/store/items', [TeamBoardApiController::class, 'storeItems'])->name('api.v1.store.items');
    Route::get('/health', [TeamBoardApiController::class, 'health'])->name('api.v1.health');
    Route::get('/supabase/status', [TeamBoardApiController::class, 'supabaseStatus'])->name('api.v1.supabase.status');
});
