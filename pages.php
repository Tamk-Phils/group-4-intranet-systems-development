<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::view('/guide', 'pages.guide')->name('guide');
});
