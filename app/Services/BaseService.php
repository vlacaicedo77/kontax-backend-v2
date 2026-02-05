<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Traits\HasApiResponse;

abstract class BaseService
{
    use HasApiResponse;

    protected $model;
    protected $filtrosPermitidos = [];

    /**
     * Filtrar registros
     */
    public function filtrar(array $params = [])
    {
        try {
            $query = $this->construirQuery();
            $this->aplicarFiltros($query, $params);
            $this->aplicarOrden($query, $params);

            if ($this->esConsultaPaginada($params)) {
                return $this->ejecutarConsultaPaginada($query, $params);
            }

            return $this->successResponse($query->get());
        } catch (\Exception $e) {
            return $this->errorResponse('Error al filtrar registros', 500, $e->getMessage());
        }
    }

    /**
     * Obtener por ID
     */
    public function obtener($id)
    {
        try {
            $registro = $this->model::findOrFail($id);
            return $this->successResponse($registro);
        } catch (\Exception $e) {
            return $this->notFoundResponse('Registro no encontrado');
        }
    }

    /**
     * Crear registro
     */
    public function crear(array $datos)
    {
        DB::beginTransaction();

        try {
            $datos = $this->preprocesarDatosCreacion($datos);
            $registro = $this->model::create($datos);

            DB::commit();
            return $this->createdResponse($registro, 'Registro creado exitosamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al crear registro', 500, $e->getMessage());
        }
    }

    /**
     * Actualizar registro
     */
    public function actualizar($id, array $datos)
    {
        DB::beginTransaction();

        try {
            $registro = $this->model::findOrFail($id);
            $datos = $this->preprocesarDatosActualizacion($datos, $registro);
            $registro->update($datos);
            $registro->refresh();

            DB::commit();
            return $this->updatedResponse($registro, 'Registro actualizado exitosamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al actualizar registro', 500, $e->getMessage());
        }
    }

    /**
     * Eliminar registro
     */
    public function eliminar($id)
    {
        DB::beginTransaction();

        try {
            $registro = $this->model::findOrFail($id);
            $registro->delete();

            DB::commit();
            return $this->deletedResponse('Registro eliminado exitosamente');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Error al eliminar registro', 500, $e->getMessage());
        }
    }

    // Métodos protegidos
    protected function construirQuery(): Builder
    {
        return $this->model::query();
    }

    protected function aplicarFiltros(Builder $query, array $params): void
    {
        foreach ($this->filtrosPermitidos as $parametro => $campo) {
            if (isset($params[$parametro])) {
                $this->aplicarFiltro($query, $campo, $params[$parametro]);
            }
        }
    }

    protected function aplicarFiltro(Builder $query, $campo, $valor): void
    {
        if (in_array(strtoupper($valor), ['IS NULL', 'IS NOT NULL'])) {
            $query->whereRaw("{$campo} {$valor}");
        } elseif (strpos($valor, '%') !== false) {
            $query->where($campo, 'LIKE', $valor);
        } else {
            $query->where($campo, $valor);
        }
    }

    protected function aplicarOrden(Builder $query, array $params): void
    {
        if (isset($params['orden_por'])) {
            $orden = $params['orden'] ?? 'asc';
            $query->orderBy($params['orden_por'], $orden);
        }
    }

    protected function esConsultaPaginada(array $params): bool
    {
        return isset($params['limite']) || isset($params['inicio']);
    }

    protected function ejecutarConsultaPaginada(Builder $query, array $params)
    {
        $limite = $params['limite'] ?? 10;
        $inicio = $params['inicio'] ?? 0;

        $total = $query->count();
        $resultados = $query->offset($inicio)->limit($limite)->get();

        $pagination = [
            'total' => $total,
            'pagina_actual' => $limite > 0 ? floor($inicio / $limite) + 1 : 1,
            'total_paginas' => $limite > 0 ? ceil($total / $limite) : 1,
            'limite' => (int)$limite,
            'inicio' => (int)$inicio
        ];

        return $this->paginatedResponse($resultados, $pagination);
    }

    protected function preprocesarDatosCreacion(array $datos): array
    {
        return $datos;
    }

    protected function preprocesarDatosActualizacion(array $datos, $registro): array
    {
        return $datos;
    }
}