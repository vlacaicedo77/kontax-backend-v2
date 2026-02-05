<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Sesion extends Model
{
    use HasFactory;

    protected $table = 's_seguridad.sesiones';
    protected $fillable = [
        'usuario_id',
        'token_refresco',
        'ip_conexion',
        'user_agent',
        'dispositivo',
        'sistema_operativo',
        'navegador',
        'es_movil',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_ultima_actividad' => 'datetime',
        'es_movil' => 'boolean',
        'usuario_id' => 'integer',
    ];

    const CREATED_AT = 'fecha_inicio';
    const UPDATED_AT = 'fecha_ultima_actividad';

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function estaActiva(int $tiempoMaximoInactividad = 1800): bool
    {
        return Carbon::now()->diffInSeconds($this->fecha_ultima_actividad) <= $tiempoMaximoInactividad;
    }

    public function actualizarActividad(): self
    {
        $this->fecha_ultima_actividad = Carbon::now();
        $this->save();

        return $this;
    }

    public static function porTokenRefresco(string $tokenRefresco): ?self
    {
        return static::where('token_refresco', $tokenRefresco)->first();
    }
}