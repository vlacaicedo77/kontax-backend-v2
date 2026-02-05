<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Menu extends Model
{
    use HasFactory;

    protected $table = 's_seguridad.menu';
    protected $fillable = [
        'menu_padre_id',
        'orden',
        'icono',
        'etiqueta',
        'tipo',
        'ruta',
        'estado',
    ];

    protected $casts = [
        'menu_padre_id' => 'integer',
        'orden' => 'integer',
        'tipo' => 'integer',
        'estado' => 'integer',
    ];

    // Relaciones
    public function padre(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_padre_id');
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(Menu::class, 'menu_padre_id')
            ->where('estado', 1)
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function perfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            Perfil::class,
            's_seguridad.perfiles_menu',
            'menu_id',
            'perfil_id'
        )->withPivot('fecha_asignacion', 'estado');
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('estado', 1);
    }

    public function scopeRaiz($query)
    {
        return $query->whereNull('menu_padre_id')
                    ->orWhere('menu_padre_id', 0);
    }
}