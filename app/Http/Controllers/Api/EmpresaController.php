<?php

namespace App\Http\Controllers\Api;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\log;

class EmpresaController extends BaseController
{
    public function __construct()
    {
        // Log para ver qué se está ignorando
        Log::debug("Configuración EmpresaController", [
            'model' => $this->model,
            'filter_mapping' => $this->filterMapping,
            'view_fields' => $this->viewFields
        ]);

        $this->model = Empresa::class;
        $this->modelName = 'empresa';
        $this->defaultResponseFields = ['id', 'usuario_id'];

        $this->fillable = [
            'usuario_id',
            'regimen_tributario_id',
            'plan_id',
            'es_contribuyente_especial',
            'numero_resolucion_contribuyente_especial',
            'es_agente_retencion',
            'es_autorretenedor',
            'actividad_economica_principal',
            'fecha_inicio_actividades',
            'obligado_contabilidad',
            'tipo_contabilidad_id',
            'debe_presentar_renta',
            'frecuencia_renta_id',
            'debe_presentar_iva',
            'frecuencia_iva_id',
            'email_contacto_administrativo',
            'telefono_contacto_administrativo',
            'estado'
        ];

        // ========== CONFIGURACIÓN DE VISTA PERSONALIZADA ==========

        $this->viewSelectAlias = 'emp';

        // Joins optimizados
        $this->viewJoins = [
            'usr' => ['s_seguridad.usuarios', 'emp.usuario_id', '=', 'usr.id'],
            'rt' => ['s_catalogos.regimenes_tributarios', 'emp.regimen_tributario_id', '=', 'rt.id'],
            'pl' => ['s_seguridad.planes', 'emp.plan_id', '=', 'pl.id'],
        ];

        // Campos adicionales de joins
        $this->viewFields = [
            'usr.numero_identificacion',
            'usr.nombre_completo',
            'usr.razon_social',
            'usr.nombre_comercial',
            'usr.identificacion_representante_legal',
            'usr.nombre_completo_representante_legal',
            'usr.email as email_usuario',
            'usr.telefono_movil as telefono_usuario',
            'rt.codigo as codigo_regimen_tributario',
            'rt.nombre as nombre_regimen_tributario',
            'pl.codigo as codigo_plan',
            'pl.nombre as nombre_plan',
        ];

        // Campos calculados
        $this->calculatedFields = [
            'estado_texto' => "CASE WHEN emp.estado = 1 THEN 'Activo' WHEN emp.estado = 0 THEN 'Inactivo' ELSE 'Desconocido' END",
            'contribuyente_especial_texto' => "CASE WHEN emp.es_contribuyente_especial = true THEN 'Sí' ELSE 'No' END",
            'agente_retencion_texto' => "CASE WHEN emp.es_agente_retencion = true THEN 'Sí' ELSE 'No' END",
            'obligado_contabilidad_texto' => "CASE WHEN emp.obligado_contabilidad = true THEN 'Sí' ELSE 'No' END",
        ];

        // Mapeo de filtros - CLAVE PARA EL FUNCIONAMIENTO
        $this->filterMapping = [
            // Filtros por campos principales
            'usuario_id' => 'emp.usuario_id',
            'estado' => 'emp.estado',
            'es_contribuyente_especial' => 'emp.es_contribuyente_especial',
            'es_agente_retencion' => 'emp.es_agente_retencion',

            // Filtros por campos de usuario
            'numero_identificacion' => 'usr.numero_identificacion',
            'nombre_completo' => 'usr.nombre_completo',
            'razon_social' => 'usr.razon_social',
            'nombre_comercial' => 'usr.nombre_comercial',
            'email_usuario' => 'usr.email',
            'telefono_usuario' => 'usr.telefono_movil',

            // Filtros por campos de catálogos
            'regimen_tributario' => 'rt.nombre',
            'plan' => 'pl.nombre',
            'codigo_regimen_tributario' => 'rt.codigo',
            'codigo_plan' => 'pl.codigo',

            // Filtros por campos calculados
            'estado_texto' => "CASE WHEN emp.estado = 1 THEN 'Activo' WHEN emp.estado = 0 THEN 'Inactivo' ELSE 'Desconocido' END",
            'contribuyente_especial_texto' => "CASE WHEN emp.es_contribuyente_especial = true THEN 'Sí' ELSE 'No' END",
        ];

        // Relaciones para cargar (solo si no están en los joins)
        //$this->withRelations = ['tipoContabilidad']; //, 'frecuenciaRenta', 'frecuenciaIva'];

        $this->validationRules = [
            'store' => [
                'usuario_id' => [
                    'required',
                    'integer',
                    $this->ruleExistsInSchema('s_seguridad', 'usuarios'),
                    $this->ruleUniqueInSchema('s_seguridad', 'empresas', 'usuario_id')
                ],
                // ... otras reglas ...
            ],
            'update' => [
                'usuario_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    $this->ruleExistsInSchema('s_seguridad', 'usuarios'),
                    $this->ruleUniqueInSchema('s_seguridad', 'empresas', 'usuario_id')
                ],
                // ... otras reglas ...
            ]
        ];
    }

    // ========== NOTA IMPORTANTE ==========
    // ¡NO NECESITAS SOBREESCRIBIR NINGÚN MÉTODO!
    // index(), store(), update(), destroy() vienen de BaseController
    // show() no es necesario porque usamos index() para todo

    /**
     * Sobrescribir validateRequest para update
     * (Opcional - solo si necesitas validaciones especiales)
     */
    protected function validateRequest(Request $request, string $type, $id = null): void
    {
        if ($type === 'update' && $id) {
            // Validaciones específicas para update
            $updateRules = [
                'usuario_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    $this->ruleExistsInSchema('s_seguridad', 'usuarios'),
                    $this->ruleUniqueInSchema('s_seguridad', 'empresas', 'usuario_id', $id)
                ],
                'regimen_tributario_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    $this->ruleExistsInSchema('s_catalogos', 'regimenes_tributarios')
                ],
                'plan_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    $this->ruleExistsInSchema('s_seguridad', 'planes')
                ],
            ];

            $request->validate($updateRules);
        }

        // Llamar al padre para validaciones de store
        parent::validateRequest($request, $type, $id);
    }
}
