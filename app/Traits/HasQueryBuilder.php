<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HasQueryBuilder
{
    protected $alwaysIgnoreParams = [
        'limite', 'inicio', 'orden', 'orden_por', 'join',
        'page', 'limit', 'per_page', 'sort', 'order', 'include'
    ];

    /**
     * Construir query básica (para cuando NO se usa vista personalizada)
     */
    protected function buildQuery(Request $request): Builder
    {
        $query = $this->model::query();

        // Cargar relaciones si se solicitan
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        // Aplicar filtros dinámicos
        foreach ($request->all() as $key => $value) {
            if ($this->shouldIgnoreParam($key)) continue;
            if (empty($value) && $value !== 0 && $value !== '0') continue;

            $this->applyFilter($query, $key, $value);
        }

        // Ordenar
        $orderBy = $request->get('orden_por', 'created_at');
        $orderDirection = $request->get('orden', 'desc');
        $query->orderBy($orderBy, $orderDirection);

        return $query;
    }

    protected function shouldIgnoreParam(string $key): bool
    {
        return in_array($key, $this->alwaysIgnoreParams);
    }

    protected function applyFilter(Builder $query, string $field, $value): void
    {
        if (!$this->campoExisteEnModelo($field)) return;

        $column = $this->resolveColumnName($field);

        if (is_array($value)) {
            $query->whereIn($column, $value);
            return;
        }

        if (is_object($value)) return;

        if (is_string($value)) {
            $upperValue = strtoupper(trim($value));

            if ($upperValue === 'IS NULL') {
                $query->whereNull($column);
                return;
            }

            if ($upperValue === 'IS NOT NULL') {
                $query->whereNotNull($column);
                return;
            }

            if (strpos($value, '%') !== false) {
                $query->where($column, 'LIKE', $value);
                return;
            }
        }

        $query->where($column, $value);
    }

    protected function campoExisteEnModelo(string $field): bool
    {
        $model = new $this->model;
        return Schema::hasColumn($model->getTable(), $field);
    }

    protected function resolveColumnName(string $field): string
    {
        $model = new $this->model;
        return "{$model->getTable()}.{$field}";
    }
}