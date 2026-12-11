<?php

use App\Http\Controllers\Api\V1\IndicadoresController;
use App\Http\Controllers\Api\V1\MunicipioController;
use App\Http\Controllers\Api\V1\UsinaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('indicadores/resumo', [IndicadoresController::class, 'resumo'])->name('api.v1.indicadores.resumo');
    Route::get('indicadores/capacidade', [IndicadoresController::class, 'capacidade'])->name('api.v1.indicadores.capacidade');
    Route::get('indicadores/evolucao', [IndicadoresController::class, 'evolucao'])->name('api.v1.indicadores.evolucao');
    Route::get('indicadores/mapa', [UsinaController::class, 'mapa'])->name('api.v1.indicadores.mapa');
    Route::get('municipios', [MunicipioController::class, 'index'])->name('api.v1.municipios.index');
    Route::get('municipios/{municipio:codigo_ibge}/usinas', [MunicipioController::class, 'usinas'])->name('api.v1.municipios.usinas');
    Route::get('municipios/{municipio:codigo_ibge}/indicadores', [MunicipioController::class, 'indicadores'])->name('api.v1.municipios.indicadores');
    Route::get('usinas', [UsinaController::class, 'index'])->name('api.v1.usinas.index');
    Route::get('usinas/{usina:ceg}', [UsinaController::class, 'show'])->name('api.v1.usinas.show');
    Route::get('usinas/{usina:ceg}/historico', [UsinaController::class, 'historico'])->name('api.v1.usinas.historico');
});
