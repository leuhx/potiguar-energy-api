<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('l5-swagger.default.api'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
