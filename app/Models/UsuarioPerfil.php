<?php
// app/Models/UsuarioPerfil.php (actualizar si es necesario)

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UsuarioPerfil extends Pivot
{
    protected $table = 's_seguridad.usuarios_perfiles';

    protected $casts = [
        'fecha_asignacion' => 'datetime',
        'estado' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public $incrementing = false;
    protected $primaryKey = ['usuario_id', 'perfil_id'];

    // Si necesitas timestamps personalizados
    const CREATED_AT = 'fecha_asignacion';
    const UPDATED_AT = null; // O actualizar según tu necesidad

    protected $fillable = [
        'usuario_id',
        'perfil_id',
        'fecha_asignacion',
        'estado'
    ];
}