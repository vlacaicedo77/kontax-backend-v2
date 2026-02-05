<?php
// app/Models/Plan.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $table = 's_seguridad.planes';

    protected $fillable = ['codigo', 'nombre', 'precio_mensual', 'estado'];

    public $timestamps = false;
}