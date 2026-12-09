<?php

use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::middleware('auth')->group(function (): void {
    Route::get('/guide', fn (): View => view('pages.guide'))->name('guide');
});
