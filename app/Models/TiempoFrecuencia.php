<?php
// app/Models/TiempoFrecuencia.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiempoFrecuencia extends Model
{
    protected $table = 's_catalogos.tiempo_frecuencia';

    protected $fillable = ['codigo', 'nombre', 'estado'];

    public $timestamps = false;
}