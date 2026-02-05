<?php
// app/Services/CatalogoService.php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CatalogoService
{
    protected $schema = 's_catalogos';

    /**
     * Consulta cualquier catálogo por nombre
     */
    public function consultarCatalogo(string $nombreCatalogo, array $filtros = []): array
    {
        try {
            $nombreTabla = Str::snake($nombreCatalogo);

            if (!$this->tablaExiste($nombreTabla)) {
                throw new ModelNotFoundException(
                    "Catálogo '{$nombreCatalogo}' no encontrado"
                );
            }

            $query = DB::table("{$this->schema}.{$nombreTabla}")
                ->select('*')
                ->where('estado', 1);

            $query = $this->aplicarFiltros($query, $nombreTabla, $filtros);
            $query = $this->aplicarOrden($query, $nombreTabla);

            // YA NO convertir a camelCase - mantener snake_case
            $resultados = $query->get()->toArray();

            return $resultados;
        } catch (\Exception $e) {
            Log::error('Error en CatalogoService::consultarCatalogo', [
                'catalogo' => $nombreCatalogo,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Aplica filtros a la consulta
     */
    protected function aplicarFiltros($query, string $tabla, array $filtros)
    {
        // Excluir parámetros que no son filtros de columna
        $excluir = ['page', 'limit', 'per_page', 'sort', 'order', 'include'];

        foreach ($filtros as $campo => $valor) {
            if (in_array($campo, $excluir) || empty($valor)) {
                continue;
            }

            // Convertir campo de camelCase a snake_case si es necesario
            $campoSnake = Str::snake($campo);

            if ($this->campoExisteEnTabla($tabla, $campoSnake)) {
                $query->where($campoSnake, $valor);
            }
        }

        return $query;
    }

    /**
     * Aplica ordenamiento automático
     */
    protected function aplicarOrden($query, string $tabla)
    {
        // Verificar columnas existentes
        $columnas = $this->obtenerColumnasTabla($tabla);

        // 1. Si existe 'orden', ordenar por orden y luego nombre
        if (in_array('orden', $columnas)) {
            if (in_array('nombre', $columnas)) {
                return $query->orderBy('orden')->orderBy('nombre');
            }
            return $query->orderBy('orden');
        }

        // 2. Si no tiene 'orden' pero tiene 'nombre'
        if (in_array('nombre', $columnas)) {
            return $query->orderBy('nombre');
        }

        // 3. Ordenar por la primera columna que no sea id
        foreach ($columnas as $columna) {
            if (!in_array($columna, ['id', 'estado', 'created_at', 'updated_at'])) {
                return $query->orderBy($columna);
            }
        }

        // 4. Último recurso: ordenar por id
        return $query->orderBy('id');
    }

    /**
     * Convierte resultados a camelCase
     */
    protected function convertirResultadosACamelCase($resultados): array
    {
        if ($resultados->isEmpty()) {
            return [];
        }

        return $resultados->map(function ($item) {
            $array = (array) $item;
            $resultado = [];

            foreach ($array as $key => $value) {
                $camelKey = Str::camel($key);
                $resultado[$camelKey] = $value;
            }

            return $resultado;
        })->toArray();
    }

    /**
     * Verifica si una tabla existe
     */
    protected function tablaExiste(string $nombreTabla): bool
    {
        try {
            $resultado = DB::selectOne(
                "
                SELECT EXISTS (
                    SELECT FROM information_schema.tables
                    WHERE table_schema = ?
                    AND table_name = ?
                ) as exists",
                [$this->schema, $nombreTabla]
            );

            return $resultado->exists ?? false;
        } catch (\Exception $e) {
            Log::warning('Error al verificar existencia de tabla', [
                'tabla' => $nombreTabla,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Obtiene las columnas de una tabla
     */
    protected function obtenerColumnasTabla(string $nombreTabla): array
    {
        try {
            $columnas = DB::select("
                SELECT column_name
                FROM information_schema.columns
                WHERE table_schema = ?
                AND table_name = ?
                ORDER BY ordinal_position
            ", [$this->schema, $nombreTabla]);

            return array_column($columnas, 'column_name');
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Verifica si un campo existe en una tabla
     */
    protected function campoExisteEnTabla(string $nombreTabla, string $campo): bool
    {
        $columnas = $this->obtenerColumnasTabla($nombreTabla);
        return in_array($campo, $columnas);
    }

    /**
     * Lista todos los catálogos disponibles
     */
    public function listarCatalogosDisponibles(): array
    {
        try {
            $tablas = DB::select("
                SELECT table_name
                FROM information_schema.tables
                WHERE table_schema = ?
                AND table_type = 'BASE TABLE'
                ORDER BY table_name
            ", [$this->schema]);

            return array_map(function ($tabla) {
                return Str::camel($tabla->table_name);
            }, $tablas);
        } catch (\Exception $e) {
            Log::error('Error al listar catálogos disponibles', [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
}
