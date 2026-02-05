<?php
// app/Services/UsuarioService.php
namespace App\Services;

use App\Models\Usuario;
use App\Helpers\Utilitario;
use Illuminate\Support\Facades\DB;

class UsuarioService extends BaseService
{
    protected $model = Usuario::class;

    protected $filtrosPermitidos = [
        'id' => 'id',
        'estado_usuario_id' => 'estado_usuario_id',
        'tipo_identificacion_id' => 'tipo_identificacion_id',
        'numero_identificacion' => 'numero_identificacion',
        'email' => 'email',
    ];

    /**
     * Crear usuario con perfiles opcionales
     */
    public function crearUsuario(array $datos, array $perfilesIds = [1]): array
    {
        DB::beginTransaction();

        try {
            // 1. Validar identificación
            $this->validarIdentificacion($datos);

            // 2. Configurar credenciales
            $datos = $this->configurarCredenciales($datos);
            $datos['estado_usuario_id'] = 1; // Pendiente

            // 3. Crear usuario
            $usuario = Usuario::create($datos);

            // 4. Asignar perfiles (siempre incluye el básico ID=1)
            if (empty($perfilesIds) || !in_array(1, $perfilesIds)) {
                $perfilesIds[] = 1; // Asegurar perfil básico
            }

            $usuario->asignarPerfiles($perfilesIds);

            DB::commit();

            return [
                'success' => true,
                'usuario' => $usuario,
                'perfiles_asignados' => $perfilesIds
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Agregar perfiles a usuario existente
     */
    public function agregarPerfiles(int $usuarioId, array $perfilesIds): array
    {
        DB::beginTransaction();

        try {
            $usuario = Usuario::findOrFail($usuarioId);
            $usuario->asignarPerfiles($perfilesIds);

            DB::commit();

            return [
                'success' => true,
                'usuario_id' => $usuarioId,
                'perfiles_agregados' => $perfilesIds
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Validar identificación (común para todos los tipos de creación)
     */
    private function validarIdentificacion(array &$datos): void
    {
        if (!isset($datos['tipo_identificacion_id'])) {
            throw new \Exception('Tipo de identificación requerido', 400);
        }

        if ($datos['tipo_identificacion_id'] == 1) {
            $this->validarCedula($datos);
        } else {
            $this->validarRUC($datos);
        }
    }

    private function validarCedula(array &$datos): void
    {
        $validacion = Utilitario::validarCedula($datos['numero_identificacion']);
        if ($validacion['resultado'] !== 'OK') {
            throw new \Exception($validacion['mensaje'], 400);
        }
    }

    private function validarRUC(array &$datos): void
    {
        $validacion = Utilitario::validarRUC($datos['numero_identificacion']);
        if ($validacion['resultado'] !== 'OK') {
            throw new \Exception($validacion['mensaje'], 400);
        }

        $datos['tipo_identificacion_id'] = Utilitario::mapearTipoRUC($validacion['tipo']);
    }

    private function configurarCredenciales(array $datos): array
    {
        // Solo si se proporciona password, generar hash
        if (isset($datos['password']) && $datos['password'] !== 'notset') {
            $datos['salt'] = bin2hex(random_bytes(8));
            $datos['password'] = hash('sha256', $datos['password'] . $datos['salt']);
            $datos['password_created_at'] = now();
        } else {
            // Credencial temporal para activación posterior
            $datos['salt'] = bin2hex(random_bytes(8));
            $datos['password'] = 'notset';
            $datos['password_created_at'] = now();
        }

        return $datos;
    }

    /**
     * Sobrescribir creación genérica para usar nuestra lógica
     */
    public function crear(array $datos)
    {
        // Por defecto solo perfil básico
        $perfilesIds = $datos['perfiles_ids'] ?? [1];

        // Remover del array de datos para que no intente guardarlo en la tabla usuarios
        unset($datos['perfiles_ids']);

        $resultado = $this->crearUsuario($datos, $perfilesIds);

        return $this->createdResponse(
            ['id' => $resultado['usuario']->id],
            'Usuario creado con perfiles asignados'
        );
    }
}