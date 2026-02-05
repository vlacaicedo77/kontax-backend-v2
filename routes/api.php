<?php
// routes/api.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Middleware\AuthenticateJwt;
use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\AddNewTokenHeader;
use App\Http\Controllers\Api\CatalogosController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\EmpresaController;

// Aplicar CORS a todas las rutas
Route::middleware([CorsMiddleware::class])->group(function () {

    // Rutas públicas (sin autenticación)
    Route::prefix('v1')->group(function () { // ← Solo v1 aquí
        // Login
        Route::post('/tokens', [AuthController::class, 'login']);

        // Refresh token
        Route::patch('/tokens', [AuthController::class, 'refreshToken']);

        // Catálogos (públicos)
        Route::prefix('catalogos')->group(function () {
            Route::get('/', [CatalogosController::class, 'index']);      // Listar disponibles
            Route::get('/{nombreCatalogo}', [CatalogosController::class, 'show']); // Consultar uno
        });
    });

    // Rutas protegidas (con autenticación JWT)
    Route::middleware([AuthenticateJwt::class, AddNewTokenHeader::class])
        ->prefix('v1') // ← Solo v1 aquí
        ->group(function () {
            // Logout
            Route::delete('/tokens/{id}', [AuthController::class, 'logout']);

            // Rutas de menú
            Route::get('/menu', [MenuController::class, 'index']);
            Route::get('/menu/plano', [MenuController::class, 'plano']);
            Route::post('/menu/verificar-acceso', [MenuController::class, 'verificarAcceso']);

            // Elimina esta línea duplicada
            // Route::delete('/tokens/{id}', [AuthController::class, 'logout']);

            // Ping autenticado
            Route::get('/ping', [AuthController::class, 'ping']);

            // Rutas para usuarios
            // CRUD completo de usuarios
            Route::apiResource('usuarios', UsuarioController::class);

            // Gestión de perfiles (opcional, ya que store acepta perfiles)
            Route::prefix('usuarios/{usuario}')->group(function () {
                Route::post('/perfiles', [UsuarioController::class, 'agregarPerfiles']);
                Route::get('/perfiles', [UsuarioController::class, 'obtenerPerfiles']);
            });

            // Rutas para empresas
            Route::prefix('empresas')->group(function () {
                Route::get('/', [EmpresaController::class, 'index']);      // Para TODO: listar, buscar, show
                Route::post('/', [EmpresaController::class, 'store']);     // Crear
                Route::put('/{id?}', [EmpresaController::class, 'update']);  // Actualizar (con o sin ID)
                Route::patch('/{id?}', [EmpresaController::class, 'update']); // Actualizar parcial
                Route::delete('/{id?}', [EmpresaController::class, 'destroy']); // Eliminar (con o sin ID)
            });

            /*
            // Rutas para Usuarios
            Route::prefix('usuarios')->group(function () {
                Route::get('/', [UsuarioController::class, 'filtrar']);
                Route::post('/', [UsuarioController::class, 'crear']);
                Route::get('/{id}', [UsuarioController::class, 'obtener']);
                Route::put('/{id}', [UsuarioController::class, 'actualizar']);
                Route::delete('/{id}', [UsuarioController::class, 'eliminar']);
                Route::post('/{id}/verificar-password', [UsuarioController::class, 'verificarPassword']);
            });

            // Rutas para Empresas
            Route::prefix('empresas')->group(function () {
                Route::get('/', [EmpresaController::class, 'filtrar']);
                Route::post('/', [EmpresaController::class, 'crear']);
                Route::get('/{id}', [EmpresaController::class, 'obtener']);
                Route::put('/{id}', [EmpresaController::class, 'actualizar']);
                Route::delete('/{id}', [EmpresaController::class, 'eliminar']);
            });*/
        });
});
