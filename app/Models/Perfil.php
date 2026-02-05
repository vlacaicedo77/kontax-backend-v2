<?php
// app/Models/Perfil.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Perfil extends Model
{
    use HasFactory;

    protected $table = 's_seguridad.perfiles';
    protected $primaryKey = 'id';

    protected $fillable = [
        'plan_id',
        'codigo',
        'nombre',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'integer',
        'plan_id' => 'integer',
        'fecha_creacion' => 'datetime',
        'fecha_actualizacion' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    /**
     * Relación con usuarios (muchos a muchos)
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(
            Usuario::class,
            's_seguridad.usuarios_perfiles',
            'perfil_id',
            'usuario_id'
        )->withPivot('fecha_asignacion', 'estado')
         ->withTimestamps('fecha_asignacion', null);
    }

    /**
     * Relación con menú (muchos a muchos)
     */
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menu::class,
            's_seguridad.perfiles_menu',
            'perfil_id',
            'menu_id'
        )->withPivot('fecha_asignacion', 'estado')
         ->withTimestamps('fecha_asignacion', null);
    }

    /**
     * Verificar si el perfil está activo
     */
    public function estaActivo(): bool
    {
        return $this->estado === 1;
    }

    /**
     * Obtener menús activos del perfil
     */
    public function menusActivos()
    {
        return $this->menus()
            ->where('s_seguridad.menu.estado', 1)
            ->wherePivot('estado', 1)
            ->orderBy('orden')
            ->orderBy('id');
    }
}