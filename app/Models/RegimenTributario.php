<?php
// app/Models/RegimenTributario.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegimenTributario extends Model
{
    protected $table = 's_catalogos.regimenes_tributarios';

    protected $fillable = ['codigo', 'nombre', 'estado'];

    public $timestamps = false;
}