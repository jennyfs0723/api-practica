<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClimaController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DepartamentoController;
use App\Http\Controllers\Api\V1\PrendaController;
use App\Http\Controllers\Api\V1\VarianteController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Autenticación pública
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');

    // Rutas protegidas por token y límite de peticiones
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        // Sesión de usuario
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Dashboard / resumen móvil
        Route::get('/resumen', [DashboardController::class, 'resumen']);

        // APIs externas integradas
        Route::get('/departamentos', [DepartamentoController::class, 'index']);
        Route::get('/clima', [ClimaController::class, 'index']);

        // Recursos principales de la tienda
        Route::apiResource('prendas', PrendaController::class);

        Route::get('variantes/{variante}/disponibilidad', [VarianteController::class, 'disponibilidad']);
        Route::apiResource('variantes', VarianteController::class);
    });
});