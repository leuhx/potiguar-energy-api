<?php

use App\Http\Controllers\Api\V1\UsinaController;
use App\Http\Controllers\Api\V1\IndicadoresController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('indicadores/resumo', [IndicadoresController::class, 'resumo'])->name('api.v1.indicadores.resumo');
    Route::get('indicadores/capacidade', [IndicadoresController::class, 'capacidade'])->name('api.v1.indicadores.capacidade');
    Route::get('usinas', [UsinaController::class, 'index'])->name('api.v1.usinas.index');
    Route::get('usinas/{usina:ceg}', [UsinaController::class, 'show'])->name('api.v1.usinas.show');
});
