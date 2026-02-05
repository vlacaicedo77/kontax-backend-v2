<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Carbon\Carbon;

class Usuario extends Model
{
    use HasFactory;

    protected $table = 's_seguridad.usuarios';
    protected $fillable = [
        'estado_usuario_id',
        'tipo_identificacion_id',
        'numero_identificacion',
        'nombre_completo',
        'razon_social',
        'nombre_comercial',
        'identificacion_representante_legal',
        'nombre_completo_representante_legal',
        'email',
        'telefono_movil',
        'password',
        'salt',
        'previous_password',
        'failed_password_attempts',
        'last_password_attempt_at',
    ];

    protected $hidden = [
        'password',
        'salt',
        'previous_password',
    ];

    protected $casts = [
        'failed_password_attempts' => 'integer',
        'password_created_at' => 'datetime',
        'last_password_attempt_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'es_movil' => 'boolean',
    ];

    // Relaciones
    public function sesiones(): HasMany
    {
        return $this->hasMany(Sesion::class, 'usuario_id');
    }

    public function tipoIdentificacion(): BelongsTo
    {
        return $this->belongsTo(TipoIdentificacion::class, 'tipo_identificacion_id');
    }

    public function estadoUsuario(): BelongsTo
    {
        return $this->belongsTo(EstadoUsuario::class, 'estado_usuario_id');
    }

    public function perfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            Perfil::class,
            's_seguridad.usuarios_perfiles',
            'usuario_id',
            'perfil_id'
        )->withPivot('fecha_asignacion', 'estado');
    }

    // Métodos de negocio
    public function sesionActiva()
    {
        return $this->sesiones()
            ->where('fecha_ultima_actividad', '>', Carbon::now()->subSeconds(
                config('clave_privada.tiempo_maximo_inactividad', 1800)
            ))
            ->latest('fecha_inicio')
            ->first();
    }

    public function estaActivo(): bool
    {
        return $this->estado_usuario_id === 2;
    }

    public function estaBloqueado(int $maxIntentos = 5, int $tiempoBloqueoSegundos = 1800): bool
    {
        if ($this->failed_password_attempts < $maxIntentos) {
            return false;
        }

        if (!$this->last_password_attempt_at) {
            return false;
        }

        return Carbon::now()->diffInSeconds($this->last_password_attempt_at) <= $tiempoBloqueoSegundos;
    }

    public function tiempoRestanteBloqueo(int $tiempoBloqueoSegundos = 1800): int
    {
        if (!$this->last_password_attempt_at) {
            return 0;
        }

        $tiempoRestante = $tiempoBloqueoSegundos -
            Carbon::now()->diffInSeconds($this->last_password_attempt_at);

        return max(0, $tiempoRestante);
    }

    public function verificarPassword(string $passwordPlana): bool
    {
        $hash = hash('sha256', $passwordPlana . $this->salt);
        return hash_equals($this->password, $hash);
    }

    public function incrementarIntentosFallidos(): self
    {
        $this->failed_password_attempts++;
        $this->last_password_attempt_at = Carbon::now();
        $this->save();

        return $this;
    }

    public function resetearIntentosFallidos(): self
    {
        $this->failed_password_attempts = 0;
        $this->save();

        return $this;
    }

    // Scopes
    public function scopePorNumeroIdentificacion($query, string $numeroIdentificacion)
    {
        return $query->where('numero_identificacion', $numeroIdentificacion);
    }

    public function scopeActivos($query)
    {
        return $query->where('estado_usuario_id', 2);
    }

    // Mutators y Accessors
    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower($value);
    }

    // Métodos para gestión de perfiles
    public function asignarPerfil(int $perfilId, bool $esBasico = false): void
    {
        // Verificar si el perfil ya está asignado
        if ($this->perfiles()->where('perfil_id', $perfilId)->exists()) {
            throw new \Exception("El usuario ya tiene asignado el perfil {$perfilId}");
        }

        // Asignar perfil
        $this->perfiles()->attach($perfilId, [
            'fecha_asignacion' => now(),
            'estado' => 1
        ]);

        // Si es el perfil básico, marcar como tal
        if ($esBasico) {
            // Podrías tener un campo en la tabla pivot para marcar perfil básico
            // O simplemente asegurarte de que siempre exista
        }
    }

    public function asignarPerfiles(array $perfilesIds): void
    {
        $perfilesExistentes = $this->perfiles()->pluck('perfil_id')->toArray();
        $perfilesNuevos = array_diff($perfilesIds, $perfilesExistentes);

        foreach ($perfilesNuevos as $perfilId) {
            $this->perfiles()->attach($perfilId, [
                'fecha_asignacion' => now(),
                'estado' => 1
            ]);
        }
    }

    public function tienePerfilBasico(): bool
    {
        return $this->perfiles()->where('perfil_id', 1)->exists();
    }

    public function asegurarPerfilBasico(): void
    {
        if (!$this->tienePerfilBasico()) {
            $this->asignarPerfil(1);
        }
    }
}
