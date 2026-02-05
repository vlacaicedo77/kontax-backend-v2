<?php
// app/Models/TipoIdentificacion.php (versión ultra simple)

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoIdentificacion extends Model
{
    protected $table = 's_catalogos.tipos_identificaciones_personas';

    protected $fillable = ['codigo', 'nombre', 'descripcion', 'estado'];

    public $timestamps = false;
}