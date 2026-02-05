<?php
// app/Services/EmpresaService.php
namespace App\Services;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Builder;

class EmpresaService extends BaseService
{
    protected $model = Empresa::class;

    /**
     * Construir query con relaciones
     */
    protected function construirQuery(): Builder
    {
        return parent::construirQuery()->with([
            'usuario',
            'regimenTributario',
            'plan',
            'tipoContabilidad',
            'frecuenciaRenta',
            'frecuenciaIva'
        ]);
    }

    /**
     * Crear empresa con validación de usuario único
     */
    public function crear(array $datos)
    {
        // Validar que el usuario no tenga ya una empresa
        $empresaExistente = Empresa::where('usuario_id', $datos['usuario_id'])->first();
        if ($empresaExistente) {
            return $this->errorResponse('El usuario ya tiene una empresa registrada', 400);
        }

        return parent::crear($datos);
    }
}