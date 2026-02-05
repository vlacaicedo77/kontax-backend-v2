<?php
// app/Models/Empresa.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    use HasFactory;

    protected $table = 's_seguridad.empresas';

    protected $fillable = [
        'usuario_id',
        'regimen_tributario_id',
        'plan_id',
        'es_contribuyente_especial',
        'numero_resolucion_contribuyente_especial',
        'fecha_designacion_contribuyente_especial',
        'es_agente_retencion',
        'es_agente_retencion_renta',
        'es_agente_retencion_iva',
        'es_agente_retencion_isd',
        'numero_resolucion_agente_retencion',
        'fecha_designacion_agente_retencion',
        'es_autorretenedor',
        'numero_resolucion_autoretenedor',
        'fecha_inicio_autoretencion',
        'porcentaje_autorretencion',
        'actividad_economica_principal',
        'fecha_inicio_actividades',
        'ingresos_anuales_estimados',
        'fecha_ultima_actualizacion_ingresos',
        'obligado_contabilidad',
        'tipo_contabilidad_id',
        'debe_presentar_renta',
        'frecuencia_renta_id',
        'debe_presentar_iva',
        'frecuencia_iva_id',
        'ruta_certificado_digital',
        'password_certificado',
        'fecha_vencimiento_certificado',
        'estado_certificado',
        'email_contacto_administrativo',
        'telefono_contacto_administrativo',
        'estado',
        'observaciones'
    ];

    protected $casts = [
        'es_contribuyente_especial' => 'boolean',
        'es_agente_retencion' => 'boolean',
        'es_agente_retencion_renta' => 'boolean',
        'es_agente_retencion_iva' => 'boolean',
        'es_agente_retencion_isd' => 'boolean',
        'es_autorretenedor' => 'boolean',
        'obligado_contabilidad' => 'boolean',
        'debe_presentar_renta' => 'boolean',
        'debe_presentar_iva' => 'boolean',
        'ingresos_anuales_estimados' => 'decimal:2',
        'porcentaje_autorretencion' => 'decimal:2',
        'fecha_designacion_contribuyente_especial' => 'date',
        'fecha_designacion_agente_retencion' => 'date',
        'fecha_inicio_autoretencion' => 'date',
        'fecha_inicio_actividades' => 'date',
        'fecha_ultima_actualizacion_ingresos' => 'date',
        'fecha_vencimiento_certificado' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',

        // AÑADE ESTOS:
        'tipo_contabilidad_id' => 'integer',
        'frecuencia_renta_id' => 'integer',
        'frecuencia_iva_id' => 'integer',
        'estado' => 'integer',
        'estado_certificado' => 'integer',
    ];

    /**
     * Relación con usuario
     */
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Relación con régimen tributario
     */
    public function regimenTributario()
    {
        return $this->belongsTo(RegimenTributario::class, 'regimen_tributario_id');
    }

    /**
     * Relación con plan
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * Relación con tipo de contabilidad (NUEVA)
     */
    public function tipoContabilidad()
    {
        // Si la tabla está en s_catalogos.tipos_contabilidad
        return $this->belongsTo(TipoContabilidad::class, 'tipo_contabilidad_id');
    }

    /**
     * Relación con frecuencia de renta (NUEVA)
     */
    /*public function frecuenciaRenta()
    {
        // Si la tabla está en s_catalogos.frecuencias_renta
        return $this->belongsTo(FrecuenciaRenta::class, 'frecuencia_renta_id');
    }

    /**
     * Relación con frecuencia de IVA (NUEVA)
     */
    /*public function frecuenciaIva()
    {
        // Si la tabla está en s_catalogos.frecuencias_iva
        return $this->belongsTo(FrecuenciaIva::class, 'frecuencia_iva_id');
    }*/
}