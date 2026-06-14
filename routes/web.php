<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JuegoController;

Route::get('/', [JuegoController::class, 'index'])->name('juego.index');

Route::post('/prolog/validar-arma', [JuegoController::class, 'validarArmaConProlog'])
    ->name('prolog.validarArma');

Route::post('/prolog/evaluar-mision', [JuegoController::class, 'evaluarMisionConProlog'])
    ->name('prolog.evaluarMision');

Route::post('/prolog/resolver-mision', [JuegoController::class, 'resolverMisionConProlog'])
    ->name('prolog.resolverMision');

Route::post('/reiniciar', [JuegoController::class, 'reiniciar'])
    ->name('juego.reiniciar');
