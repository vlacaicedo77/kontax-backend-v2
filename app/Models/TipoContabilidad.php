<?php
// app/Models/TipoContabilidad.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoContabilidad extends Model
{
    protected $table = 's_catalogos.tipos_contabilidad';

    protected $fillable = ['codigo', 'nombre', 'estado'];

    public $timestamps = false;
}