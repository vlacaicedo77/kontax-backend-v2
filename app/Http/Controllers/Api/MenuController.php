<?php
// app/Http/Controllers/Api/MenuController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MenuController extends Controller
{
    private MenuService $menuService;

    public function __construct(MenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    /**
     * Obtener menú del usuario actual
     * GET /api/menu
     */
    public function index(Request $request)
    {
        try {
            if (!$request->user()) {
                return response()->json([
                    'estado' => 'ERR',
                    'mensaje' => 'Usuario no autenticado'
                ], 401);
            }

            $usuarioId = $request->user()->id;
            $resultado = $this->menuService->obtenerMenuUsuario($usuarioId);

            return response()->json($resultado, 200);

        } catch (\Exception $e) {
            Log::error('Error obteniendo menú: ' . $e->getMessage());

            // Usar el método público del servicio
            return response()->json(
                $this->menuService->getEstructuraError('Error interno del servidor'),
                500
            );
        }
    }

    /**
     * Obtener menú plano
     * GET /api/menu/plano
     */
    public function plano(Request $request)
    {
        try {
            if (!$request->user()) {
                return response()->json([
                    'estado' => 'ERR',
                    'mensaje' => 'Usuario no autenticado'
                ], 401);
            }

            $usuarioId = $request->user()->id;
            $menu = $this->menuService->obtenerMenuPlano($usuarioId);

            return response()->json([
                'estado' => 'OK',
                'menu' => $menu,
                'total' => count($menu)
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error obteniendo menú plano: ' . $e->getMessage());

            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Error al obtener el menú',
                'menu' => []
            ], 500);
        }
    }

    /**
     * Verificar acceso a ruta
     * POST /api/menu/verificar-acceso
     */
    public function verificarAcceso(Request $request)
    {
        try {
            $validated = $request->validate([
                'ruta' => 'required|string'
            ]);

            if (!$request->user()) {
                return response()->json([
                    'estado' => 'ERR',
                    'mensaje' => 'Usuario no autenticado'
                ], 401);
            }

            $usuarioId = $request->user()->id;
            $tieneAcceso = $this->menuService->tieneAccesoARuta($usuarioId, $validated['ruta']);

            return response()->json([
                'estado' => 'OK',
                'tieneAcceso' => $tieneAcceso,
                'ruta' => $validated['ruta']
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error verificando acceso: ' . $e->getMessage());

            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Error al verificar acceso',
                'tieneAcceso' => false
            ], 500);
        }
    }

    /**
     * Obtener estadísticas
     * GET /api/menu/estadisticas
     */
    public function estadisticas(Request $request)
    {
        try {
            if (!$request->user()) {
                return response()->json([
                    'estado' => 'ERR',
                    'mensaje' => 'Usuario no autenticado'
                ], 401);
            }

            $usuarioId = $request->user()->id;
            $estadisticas = $this->menuService->obtenerEstadisticasMenu($usuarioId);

            return response()->json($estadisticas, 200);

        } catch (\Exception $e) {
            Log::error('Error obteniendo estadísticas: ' . $e->getMessage());

            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Error al obtener estadísticas'
            ], 500);
        }
    }
}