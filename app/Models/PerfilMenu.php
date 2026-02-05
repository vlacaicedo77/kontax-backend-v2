<?php
// app/Models/PerfilMenu.php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PerfilMenu extends Pivot
{
    protected $table = 's_seguridad.perfiles_menu';

    protected $casts = [
        'fecha_asignacion' => 'datetime',
        'estado' => 'integer',
    ];

    public $incrementing = false;
    protected $primaryKey = ['perfil_id', 'menu_id'];
}