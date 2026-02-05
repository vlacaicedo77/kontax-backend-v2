<?php
// app/Http/Controllers/Api/UsuarioController.php
namespace App\Http\Controllers\Api;

use App\Models\Usuario;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends BaseController
{
    private UsuarioService $usuarioService;

    public function __construct(UsuarioService $usuarioService)
    {
        $this->model = Usuario::class;
        $this->modelName = 'usuario';
        $this->fillable = [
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
            'password', // Ahora acepta password directamente
        ];

        $this->validationRules = [
            'store' => [
                'tipo_identificacion_id' => 'required|integer|in:1,2,3,4',
                'numero_identificacion' => 'required|string|max:13|unique:s_seguridad.usuarios',
                'nombre_completo' => 'required|string|max:256',
                'email' => 'required|email|max:256|unique:s_seguridad.usuarios',
                'password' => 'nullable|string|min:6',
                'perfiles_ids' => 'sometimes|array',
                'perfiles_ids.*' => 'integer|exists:s_seguridad.perfiles,id',
            ],
            'update' => [
                'numero_identificacion' => 'required|string|max:13|unique:s_seguridad.usuarios,numero_identificacion,{id}',
                'email' => 'required|email|max:256|unique:s_seguridad.usuarios,email,{id}',
                'password' => 'nullable|string|min:6',
            ]
        ];

        $this->usuarioService = $usuarioService;
    }

    /**
     * POST /usuarios - Crear usuario con perfiles opcionales
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Usar el servicio unificado
            $resultado = $this->usuarioService->crear($request->all());
            return $resultado;

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /usuarios/{id}/perfiles - Agregar perfiles a usuario existente
     */
    public function agregarPerfiles(Request $request, $id): JsonResponse
    {
        try {
            $request->validate([
                'perfiles_ids' => 'required|array|min:1',
                'perfiles_ids.*' => 'integer|exists:s_seguridad.perfiles,id'
            ]);

            $resultado = $this->usuarioService->agregarPerfiles($id, $request->input('perfiles_ids'));

            return response()->json([
                'estado' => 'OK',
                'mensaje' => 'Perfiles agregados exitosamente',
                'resultado' => $resultado
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * GET /usuarios/{id}/perfiles - Obtener perfiles del usuario
     */
    public function obtenerPerfiles($id): JsonResponse
    {
        try {
            $usuario = Usuario::with('perfiles')->findOrFail($id);

            return response()->json([
                'estado' => 'OK',
                'usuario_id' => $usuario->id,
                'perfiles' => $usuario->perfiles
            ]);

        } catch (\Exception $e) {
            return $this->notFoundResponse('Usuario no encontrado');
        }
    }
}