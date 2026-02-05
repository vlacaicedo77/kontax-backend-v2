<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

trait HasSchemaValidation
{
    /**
     * Validar que existe un registro en una tabla con esquema
     */
    protected function validateExistsInSchema(string $schema, string $table, string $column, $value): bool
    {
        $fullTable = "{$schema}.{$table}";
        return DB::table($fullTable)->where($column, $value)->exists();
    }

    /**
     * Validar que es único en una tabla con esquema
     */
    protected function validateUniqueInSchema(string $schema, string $table, string $column, $value, $ignoreId = null): bool
    {
        $fullTable = "{$schema}.{$table}";
        $query = DB::table($fullTable)->where($column, $value);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        return !$query->exists();
    }

    /**
     * Regla de validación para exists con esquema
     */
    protected function ruleExistsInSchema(string $schema, string $table, string $column = 'id'): \Closure
    {
        return function ($attribute, $value, $fail) use ($schema, $table, $column) {
            if (!$this->validateExistsInSchema($schema, $table, $column, $value)) {
                $fail("El {$attribute} seleccionado no es válido.");
            }
        };
    }

    /**
     * Regla de validación para unique con esquema
     */
    protected function ruleUniqueInSchema(string $schema, string $table, string $column, $ignoreId = null): \Closure
    {
        return function ($attribute, $value, $fail) use ($schema, $table, $column, $ignoreId) {
            if (!$this->validateUniqueInSchema($schema, $table, $column, $value, $ignoreId)) {
                $fail("El {$attribute} ya está en uso.");
            }
        };
    }
}