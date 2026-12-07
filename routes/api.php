<?php

use App\Http\Controllers\Api\V1\UsinaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('usinas', [UsinaController::class, 'index'])->name('api.v1.usinas.index');
    Route::get('usinas/{usina:ceg}', [UsinaController::class, 'show'])->name('api.v1.usinas.show');
});
