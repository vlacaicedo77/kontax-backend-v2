<?php
// app/Http\Controllers\Api\CatalogosController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CatalogoService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CatalogosController extends Controller
{
    public function __construct(
        protected CatalogoService $catalogoService
    ) {}

    /**
     * Consulta cualquier catálogo
     * GET /api/catalogos/{nombreCatalogo}
     */
    public function show(string $nombreCatalogo, Request $request): JsonResponse
    {
        try {
            $filtros = $request->query();
            $resultado = $this->catalogoService->consultarCatalogo($nombreCatalogo, $filtros);

            return response()->json([
                'estado' => 'OK',
                'resultado' => $resultado
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'estado' => 'ERROR',
                'mensaje' => $e->getMessage(),
                'resultado' => []
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'estado' => 'ERROR',
                'mensaje' => 'Error interno al consultar el catálogo',
                'resultado' => []
            ], 500);
        }
    }

    /**
     * Lista catálogos disponibles
     * GET /api/catalogos
     */
    public function index(): JsonResponse
    {
        $catalogos = $this->catalogoService->listarCatalogosDisponibles();

        return response()->json([
            'estado' => 'OK',
            'resultado' => $catalogos
        ]);
    }
}