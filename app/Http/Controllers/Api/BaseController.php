<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\HasQueryBuilder;
use App\Traits\HasApiResponse;
use App\Traits\HasSchemaValidation;
use App\Traits\HasAuthenticatedUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

abstract class BaseController extends Controller
{
    use HasQueryBuilder, HasApiResponse, HasSchemaValidation, HasAuthenticatedUser;

    protected $model;
    protected $modelName;
    protected $fillable = [];
    protected $validationRules = [];
    protected $viewJoins = [];
    protected $viewFields = [];
    protected $calculatedFields = [];
    protected $filterMapping = [];
    protected $withRelations = [];
    protected $viewSelectAlias = 'tbl';
    protected $defaultResponseFields = ['id'];

    // ========== MÉTODOS PRINCIPALES MEJORADOS ==========

    public function index(Request $request): JsonResponse
    {
        try {
            Log::debug("Parámetros recibidos en index", [
                'todos_los_params' => $request->all(),
                'query_params' => $request->query(),
                'url_completa' => $request->fullUrl()
            ]);
            // Determinar si usar vista personalizada o consulta simple
            if ($this->useCustomView()) {
                $query = $this->buildCustomViewQuery();
            } else {
                $query = $this->model::query();
                if (!empty($this->withRelations)) {
                    $query->with($this->withRelations);
                }
            }

            // 1. APLICAR FILTROS SI HAY PARÁMETROS
            $params = $request->all();
            $ignoreParams = ['limite', 'inicio', 'orden', 'orden_por', 'page', 'limit'];

            // Filtrar solo parámetros que NO son de control
            $searchParams = array_diff_key($params, array_flip($ignoreParams));

            if (!empty($searchParams)) {
                // Si hay parámetros de búsqueda, aplicarlos
                $this->applyCustomFilters($query, $searchParams, $this->useCustomView());
            }

            // 2. APLICAR ORDENAMIENTO (siempre, incluso sin filtros)
            $this->applyCustomOrder($query, $request, $this->useCustomView());

            // 3. MANEJAR RESULTADOS
            // Si hay parámetros de búsqueda específicos (no solo de control)
            if (!empty($searchParams)) {
                $count = $query->count();

                // Si no encuentra nada con filtros específicos, devolver 404
                if ($count === 0) {
                    return $this->notFoundResponse();
                }

                // Si hay un solo resultado con filtro de ID, devolver el objeto directamente
                if (isset($searchParams['id']) && count($searchParams) === 1 && $count === 1) {
                    $resultado = $query->first();
                    return $this->successResponse($resultado);
                }
            }

            // 4. PAGINACIÓN (si se solicita)
            if ($this->esConsultaPaginada($request)) {
                return $this->paginate($query, $request);
            }

            // 5. OBTENER RESULTADOS FINALES
            $resultados = $query->get();

            // Si no hay resultados después de filtros
            if ($resultados->isEmpty() && !empty($searchParams)) {
                return $this->notFoundResponse();
            }

            return $this->successResponse($resultados);
        } catch (\Exception $e) {
            Log::error("Error en index de {$this->modelName}: " . $e->getMessage());
            return $this->errorResponse('Error al consultar los datos', 500, $e->getMessage());
        }
    }

    /**
     * SHOW MEJORADO - Genérico y reutilizable
     * Puede buscar por ID o por múltiples parámetros
     */
    public function show(Request $request, $id = null): JsonResponse
    {
        try {
            // Determinar si usar vista personalizada o consulta simple
            if ($this->useCustomView()) {
                $query = $this->buildCustomViewQuery();
            } else {
                $query = $this->model::query();
                if (!empty($this->withRelations)) {
                    $query->with($this->withRelations);
                }
            }

            // Si se proporciona un ID específico, buscar por ID
            if ($id !== null) {
                $registro = $query->find($id);
                if (!$registro) {
                    return $this->notFoundResponse();
                }
                return $this->successResponse($registro);
            }

            // Si no hay ID, buscar por parámetros en la request
            // Esta es la parte que te permite filtrar con múltiples parámetros
            $params = $request->all();

            // Eliminar parámetros de control
            $ignoreParams = ['limite', 'inicio', 'orden', 'orden_por', 'page', 'limit'];
            foreach ($ignoreParams as $ignore) {
                unset($params[$ignore]);
            }

            // Si no hay parámetros de búsqueda, devolver error
            if (empty($params)) {
                return $this->errorResponse('Se requiere al menos un parámetro de búsqueda', 400);
            }

            // Aplicar filtros personalizados
            $this->applyCustomFilters($query, $params, $this->useCustomView());

            // Aplicar ordenamiento si se especifica
            if ($request->has('orden_por')) {
                $this->applyCustomOrder($query, $request, $this->useCustomView());
            }

            // Obtener resultados
            $registros = $query->get();

            if ($registros->isEmpty()) {
                return $this->notFoundResponse();
            }

            return $this->successResponse($registros);
        } catch (\Exception $e) {
            Log::error("Error en show de {$this->modelName}: " . $e->getMessage());
            return $this->errorResponse('Error al buscar el registro', 500, $e->getMessage());
        }
    }

    /**
     * INDEX PERSONALIZADO para vistas complejas
     */
    protected function customIndex(Request $request): JsonResponse
    {
        try {
            $query = $this->buildCustomViewQuery();

            // Aplicar filtros personalizados
            $this->applyCustomFilters($query, $request->all(), true);

            // Aplicar ordenamiento personalizado
            $this->applyCustomOrder($query, $request, true);

            // Manejar paginación
            if ($this->esConsultaPaginada($request)) {
                return $this->paginate($query, $request);
            }

            $resultados = $query->get();
            return $this->successResponse($resultados);
        } catch (\Exception $e) {
            Log::error("Error en customIndex de {$this->modelName}: " . $e->getMessage());
            return $this->errorResponse('Error en consulta personalizada', 500, $e->getMessage());
        }
    }

    // ========== MÉTODOS DE CONSTRUCCIÓN DE QUERY ==========

    /**
     * Determinar si usar vista personalizada
     */
    protected function useCustomView(): bool
    {
        return !empty($this->viewJoins) || !empty($this->viewFields) || !empty($this->calculatedFields);
    }

    /**
     * Construir query para vista personalizada - VERSIÓN CORREGIDA
     */
    protected function buildCustomViewQuery(): Builder
    {
        $modelInstance = new $this->model;
        $tableName = $modelInstance->getTable();
        $alias = $this->viewSelectAlias;

        // Crear query base
        $query = $this->model::query();

        // Configurar selects
        $selects = ["{$alias}.*"];

        // Agregar campos de vista
        foreach ($this->viewFields as $field) {
            $selects[] = $field;
        }

        // Agregar campos calculados
        foreach ($this->calculatedFields as $aliasName => $expression) {
            $selects[] = DB::raw("({$expression}) as {$aliasName}");
        }

        // Configurar query desde tabla con alias
        $query->select($selects)->from(DB::raw("{$tableName} as {$alias}"));

        // Aplicar joins
        $this->applyCustomJoins($query, $alias);

        // Cargar relaciones adicionales
        if (!empty($this->withRelations)) {
            $query->with($this->withRelations);
        }

        return $query;
    }

    /**
     * Aplicar joins personalizados
     */
    protected function applyCustomJoins(Builder $query, string $mainAlias): void
    {
        foreach ($this->viewJoins as $joinAlias => $joinConfig) {
            if (count($joinConfig) === 4) {
                [$table, $first, $operator, $second] = $joinConfig;

                // Asegurar que la primera columna tenga el alias principal si no lo tiene
                if (!str_contains($first, '.')) {
                    $first = "{$mainAlias}.{$first}";
                }

                $query->join("{$table} as {$joinAlias}", $first, $operator, $second);
            }
        }
    }

    /**
     * Aplicar filtros - VERSIÓN CON VALIDACIÓN DE VALORES
     */
    protected function applyCustomFilters(Builder $query, array $params, bool $isCustomView = false): void
    {
        foreach ($params as $key => $value) {
            // 1. Ignorar parámetros de control
            if ($this->shouldIgnoreParam($key)) {
                continue;
            }

            // 2. Ignorar valores complejos (objetos, arrays asociativos)
            if ($this->isComplexValue($value)) {
                Log::debug("Ignorando parámetro complejo", ['key' => $key, 'type' => gettype($value)]);
                continue;
            }

            // 3. Ignorar valores vacíos
            if ($this->isEmptyValue($value)) {
                continue;
            }

            // 4. Resolver y aplicar filtro
            $column = $isCustomView
                ? $this->resolveCustomViewColumn($key)
                : $this->resolveGenericColumn($key);

            if (!empty($column)) {
                $this->applyWhereClause($query, $column, $value);
            }
        }
    }

    /**
     * Aplicar ordenamiento personalizado
     */
    protected function applyCustomOrder(Builder $query, Request $request, bool $isCustomView = false): void
    {
        $orderBy = $request->get('orden_por', 'id');
        $orderDirection = $request->get('orden', 'desc');

        $column = $isCustomView
            ? $this->resolveCustomViewColumn($orderBy)
            : $this->resolveGenericColumn($orderBy);

        $query->orderBy($column, $orderDirection);
    }

    /**
     * Aplicar filtros genéricos (para consultas simples)
     */
    protected function applyGenericFilters(Builder $query, Request $request): void
    {
        foreach ($request->all() as $key => $value) {
            if ($this->shouldIgnoreParam($key)) {
                continue;
            }

            if ($this->isEmptyValue($value)) {
                continue;
            }

            $column = $this->resolveGenericColumn($key);
            $this->applyWhereClause($query, $column, $value);
        }
    }

    /**
     * Aplicar ordenamiento genérico
     */
    protected function applyGenericOrder(Builder $query, Request $request): void
    {
        $orderBy = $request->get('orden_por', 'id');
        $orderDirection = $request->get('orden', 'desc');

        $query->orderBy($this->resolveGenericColumn($orderBy), $orderDirection);
    }

    // ========== MÉTODOS DE RESOLUCIÓN ==========

    /**
     * Resolver columna para vista personalizada
     */
    protected function resolveCustomViewColumn(string $field): string
    {
        $fieldSnake = Str::snake($field);

        Log::debug("Resolviendo columna para filtro", [
            'field' => $field,
            'field_snake' => $fieldSnake,
            'filter_mapping' => array_keys($this->filterMapping),
            'calculated_fields' => array_keys($this->calculatedFields)
        ]);

        // 1. Buscar en mapeo directo
        if (isset($this->filterMapping[$fieldSnake])) {
            Log::debug("Encontrado en filterMapping", ['columna' => $this->filterMapping[$fieldSnake]]);
            return $this->filterMapping[$fieldSnake];
        }

        // 2. Buscar en campos calculados (ya incluyen expresión completa)
        if (isset($this->calculatedFields[$fieldSnake])) {
            Log::debug("Encontrado en calculatedFields", ['expresion' => $this->calculatedFields[$fieldSnake]]);
            return "({$this->calculatedFields[$fieldSnake]})";
        }

        // 3. Buscar en viewFields
        foreach ($this->viewFields as $viewField) {
            // Si tiene alias
            if (preg_match('/^(.*?)\s+as\s+' . preg_quote($fieldSnake, '/') . '$/i', $viewField, $matches)) {
                Log::debug("Encontrado en viewFields con alias", ['columna' => trim($matches[1])]);
                return trim($matches[1]);
            }
            // Si el campo es exactamente el buscado
            if (trim($viewField) === $fieldSnake) {
                Log::debug("Encontrado en viewFields exacto", ['columna' => $viewField]);
                return $viewField;
            }
        }

        // 4. Por defecto, campo de la tabla principal con alias
        $defaultColumn = "{$this->viewSelectAlias}.{$fieldSnake}";
        Log::debug("Usando columna por defecto", ['columna' => $defaultColumn]);
        return $defaultColumn;
    }

    /**
     * Resolver columna para consulta genérica
     */
    protected function resolveGenericColumn(string $field): string
    {
        $model = new $this->model;
        $table = $model->getTable();
        $fieldSnake = Str::snake($field);

        return "{$table}.{$fieldSnake}";
    }

    /**
     * Aplicar cláusula WHERE de manera segura
     */
    protected function applyWhereClause(Builder $query, string $column, $value): void
    {
        // Si el valor está vacío después de trim, no aplicar
        if (is_string($value)) {
            $trimmedValue = trim($value);
            if ($trimmedValue === '') {
                return;
            }
        }
        // Detectar si es una expresión SQL (contiene CASE, CAST, función, etc.)
        $isSqlExpression = preg_match('/\b(CASE|CAST|COALESCE|to_char|date_part|extract|concat)\b/i', $column) ||
            str_contains(strtoupper($column), 'CASE WHEN');

        if ($isSqlExpression) {
            if (is_array($value)) {
                $placeholders = implode(',', array_fill(0, count($value), '?'));
                $query->whereRaw("({$column}) IN ({$placeholders})", $value);
            } elseif (is_string($value) && strtoupper(trim($value)) === 'IS NULL') {
                $query->whereRaw("({$column}) IS NULL");
            } elseif (is_string($value) && strtoupper(trim($value)) === 'IS NOT NULL') {
                $query->whereRaw("({$column}) IS NOT NULL");
            } elseif (is_string($value) && strpos($value, '%') !== false) {
                $query->whereRaw("({$column}) LIKE ?", [$value]);
            } else {
                $query->whereRaw("({$column}) = ?", [$value]);
            }
            return;
        }

        // Para columnas normales
        if (is_array($value)) {
            $query->whereIn($column, $value);
        } elseif (is_string($value) && strtoupper(trim($value)) === 'IS NULL') {
            $query->whereNull($column);
        } elseif (is_string($value) && strtoupper(trim($value)) === 'IS NOT NULL') {
            $query->whereNotNull($column);
        } elseif (is_string($value) && strpos($value, '%') !== false) {
            $query->where($column, 'LIKE', $value);
        } else {
            $query->where($column, '=', $value);
        }
    }

    // ========== MÉTODOS AUXILIARES ==========

    protected function shouldIgnoreParam(string $key): bool
    {
        $ignoreParams = [
            'limite', 'inicio', 'orden', 'orden_por',
            'page', 'limit', 'per_page', 'include', 'with'
        ];

        return in_array($key, $ignoreParams);
    }

    /**
     * Verificar si valor es un objeto/array complejo (debe ignorarse)
     */
    protected function isComplexValue($value): bool
    {
        if (is_array($value)) {
            // Si es array asociativo (objeto) o multidimensional
            return !array_is_list($value) || $this->isMultidimensional($value);
        }

        // Si es objeto
        return is_object($value);
    }

    protected function isMultidimensional(array $array): bool
    {
        foreach ($array as $value) {
            if (is_array($value)) {
                return true;
            }
        }
        return false;
    }

    protected function isEmptyValue($value): bool
    {
        return empty($value) && $value !== 0 && $value !== '0';
    }

    protected function esConsultaPaginada(Request $request): bool
    {
        return $request->has('limite') || $request->has('inicio');
    }

    protected function paginate(Builder $query, Request $request): JsonResponse
    {
        $limite = (int) $request->get('limite', 10);
        $inicio = (int) $request->get('inicio', 0);

        $total = $query->count();
        $resultados = $query->offset($inicio)->limit($limite)->get();

        $pagination = [
            'total' => $total,
            'pagina_actual' => $limite > 0 ? floor($inicio / $limite) + 1 : 1,
            'total_paginas' => $limite > 0 ? ceil($total / $limite) : 1,
            'limite' => $limite,
            'inicio' => $inicio
        ];

        return $this->paginatedResponse($resultados, $pagination);
    }

    /**
     * Crear nuevo registro
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validar datos
            $this->validateRequest($request, 'store');

            // Obtener y procesar datos
            $data = $request->only($this->fillable);
            $processedData = $this->preprocessStoreData($data);

            // Crear registro
            $registro = $this->model::create($processedData);

            // Obtener datos para respuesta
            $responseData = $this->getResponseData($registro, $request);

            // Cargar relaciones si existen
            /*if (!empty($this->withRelations)) {
                $registro->load($this->withRelations);
            }*/

            return $this->successResponse(
                $responseData,
                ucfirst($this->modelName) . ' creado exitosamente.',
                201
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
        } catch (\Illuminate\Database\QueryException $e) {
            // NUEVO: Manejo de errores de unicidad en BD
            return $this->handleDatabaseUniqueError($e);
        } catch (\Exception $e) {
            Log::error("Error en store de {$this->modelName}: " . $e->getMessage());
            return $this->errorResponse('Error al crear el registro', 500, $e->getMessage());
        }
    }

    /**
     * Update universal - acepta ID en ruta O filtros en query params
     */
    public function update(Request $request, $id = null): JsonResponse
    {
        try {
            // Si hay ID en ruta, usarlo como filtro principal
            $filtros = $request->query();

            // Si hay ID en ruta, agregarlo a los filtros
            if ($id !== null) {
                $filtros['id'] = $id;
            }

            // Remover parámetros de control
            $this->removerParametrosControl($filtros);

            // Validar que haya al menos un filtro
            if (empty($filtros)) {
                return $this->errorResponse('Se requiere al menos un filtro (id en ruta o parámetros)', 400);
            }

            // Buscar registros
            $query = $this->model::query();
            $this->aplicarFiltros($query, $filtros);

            // OPCIONAL: Validar que solo se actualice un registro
            $registros = $query->get();

            if ($registros->isEmpty()) {
                return $this->notFoundResponse();
            }

            // Si quieres asegurar que solo se actualice uno
            if ($registros->count() > 1) {
                return $this->errorResponse(
                    'Solo se puede actualizar un registro a la vez',
                    400
                );
            }

            $registro = $registros->first();

            // Validar datos
            $this->validateRequest($request, 'update', $registro->id);

            // Preparar datos
            $datos = $request->only($this->fillable);
            $datosProcesados = $this->preprocessUpdateData($datos, $registro);

            // Actualizar
            $registro->update($datosProcesados);

            // Obtener datos para respuesta (consistente con store)
            $responseData = $this->getResponseData($registro, $request);

            return $this->successResponse(
                $responseData,
                ucfirst($this->modelName) . ' actualizado exitosamente.'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
        } catch (\Illuminate\Database\QueryException $e) {
            // NUEVO: Manejo de errores de unicidad en BD
            return $this->handleDatabaseUniqueError($e);
        } catch (\Exception $e) {
            Log::error("Error en update de {$this->modelName}: " . $e->getMessage());
            return $this->errorResponse('Error al actualizar registro(s)', 500, $e->getMessage());
        }
    }
    /**
     * Delete universal - acepta ID en ruta O filtros en query params
     */
    public function destroy(Request $request, $id = null): JsonResponse
    {
        try {
            // Si hay ID en ruta, usarlo como filtro principal
            $filtros = $request->query();

            // Si hay ID en ruta, agregarlo a los filtros
            if ($id !== null) {
                $filtros['id'] = $id;
            }

            // Remover parámetros de control
            $this->removerParametrosControl($filtros);

            // Validar que haya al menos un filtro
            if (empty($filtros)) {
                return $this->errorResponse('Se requiere al menos un filtro (id en ruta o parámetros)', 400);
            }

            // Buscar registros
            $query = $this->model::query();
            $this->aplicarFiltros($query, $filtros);

            // OPCIONAL: Validar que solo se elimine un registro
            $registros = $query->get();

            if ($registros->isEmpty()) {
                return $this->notFoundResponse();
            }

            // Si quieres asegurar que solo se elimine uno
            if ($registros->count() > 1) {
                return $this->errorResponse(
                    'Solo se puede eliminar un registro a la vez',
                    400
                );
            }

            $registro = $registros->first();
            $registroId = $registro->id;
            $registro->delete();

            // Respuesta simple y consistente
            return $this->successResponse(
                ['id' => $registroId],
                ucfirst($this->modelName) . ' eliminado exitosamente.'
            );
        } catch (\Exception $e) {
            Log::error("Error en destroy de {$this->modelName}: " . $e->getMessage());
            return $this->errorResponse('Error al eliminar registro(s)', 500, $e->getMessage());
        }
    }

    /**
     * Aplicar filtros a query (método auxiliar)
     */
    protected function aplicarFiltros($query, array $filtros): void
    {
        foreach ($filtros as $campo => $valor) {
            if (is_array($valor)) {
                $query->whereIn($campo, $valor);
            } else {
                $query->where($campo, $valor);
            }
        }
    }

    /**
     * Remover parámetros de control de los filtros
     */
    protected function removerParametrosControl(array &$filtros): void
    {
        $parametrosControl = ['_method', '_token', 'campos', 'include', 'with'];

        foreach ($parametrosControl as $param) {
            unset($filtros[$param]);
        }
    }

    /**
     * Validar request para store/update
     */
    protected function validateRequest(Request $request, string $type, $id = null): void
    {
        // Si no hay reglas definidas, no validar
        if (empty($this->validationRules)) {
            return;
        }

        $rules = $this->validationRules[$type] ?? [];

        if ($type === 'update' && $id) {
            // Ajustar reglas unique para update
            foreach ($rules as $field => &$rule) {
                if (is_string($rule) && str_contains($rule, 'unique:')) {
                    $table = $this->model::make()->getTable();
                    $rule = str_replace('unique:', "unique:{$table},{$field},{$id},id", $rule);
                }
            }
        }

        $request->validate($rules);
    }

    /**
     * Obtener datos de respuesta según configuración
     */
    protected function getResponseData($model, Request $request): array
    {
        // Si se especifican campos en la solicitud
        if ($request->has('campos')) {
            $campos = explode(',', $request->input('campos'));
            return $model->only($campos);
        }

        // Si se especifican campos en la configuración del controlador
        if (!empty($this->defaultResponseFields)) {
            return $model->only($this->defaultResponseFields);
        }

        // Por defecto, solo el ID
        return ['id' => $model->id];
    }

    /**
     * Manejar errores de unicidad de base de datos - Solo PostgreSQL
     */
    protected function handleDatabaseUniqueError(\Illuminate\Database\QueryException $e): JsonResponse
    {
        // PostgreSQL: código 23505 para violación de unicidad
        if ($e->getCode() == '23505') {
            $fieldName = null;
            $customMessage = null;

            // Extraer nombre del campo del mensaje de error
            if (preg_match('/Key \((.*?)\)=/', $e->getMessage(), $matches)) {
                $fieldName = $matches[1];
            }

            if ($fieldName) {
                // Intentar obtener mensaje personalizado del controlador hijo
                if (method_exists($this, 'getUniqueErrorMessage')) {
                    $customMessage = $this->getUniqueErrorMessage($fieldName);
                }

                // Si no hay mensaje personalizado, usar uno genérico
                if (!$customMessage) {
                    // Convertir snake_case a texto legible básico
                    $fieldReadable = str_replace('_', ' ', $fieldName);
                    $customMessage = "Ya existe un registro con el mismo valor para '{$fieldReadable}'.";
                }

                return $this->errorResponse($customMessage, 422);
            }
        }

        // Si no es error de unicidad de PostgreSQL, loguear y retornar error genérico
        Log::error("Error de BD en {$this->modelName}: " . $e->getMessage());
        return $this->errorResponse('Error en la base de datos', 500, $e->getMessage());
    }

    // En BaseController.php, agrega estos métodos si no existen:

    /**
     * Procesar datos antes de almacenar (puede ser sobrescrito por controladores hijos)
     */
    protected function preprocessStoreData(array $data): array
    {
        // Por defecto, retornar los datos sin modificar
        // Los controladores hijos pueden sobrescribir este método
        return $data;
    }

    /**
     * Procesar datos antes de actualizar (puede ser sobrescrito por controladores hijos)
     */
    protected function preprocessUpdateData(array $data, $model = null): array
    {
        // Por defecto, retornar los datos sin modificar
        // Los controladores hijos pueden sobrescribir este método
        return $data;
    }
}
