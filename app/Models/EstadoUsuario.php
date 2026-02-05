<?php
// app/Models/EstadoUsuario.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoUsuario extends Model
{
    use HasFactory;

    protected $table = 's_catalogos.estados_usuarios';
    //protected $primaryKey = 'id';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
        'fecha_creacion' => 'datetime',
    ];

    const CREATED_AT = 'fecha_creacion';
    const UPDATED_AT = null;

    /**
     * Relación con usuarios
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'estado_usuario_id');
    }

    /**
     * Verificar si el estado está activo
     */
    public function estaActivo(): bool
    {
        return $this->estado === 1;
    }

    /**
     * Obtener por código
     */
    public static function porCodigo(string $codigo): ?self
    {
        return static::where('codigo', $codigo)->first();
    }

    /**
     * Obtener solo estados activos
     */
    public function scopeActivos($query)
    {
        return $query->where('estado', 1);
    }
}