<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Usuario;
use App\Models\Sesion;
use App\Services\JwtService;
use App\Services\RsaService;
use App\Services\DetectorDispositivoService;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function __construct(
        private JwtService $jwtService,
        private RsaService $rsaService,
        private DetectorDispositivoService $detectorService,
        private MenuService $menuService
    ) {}

    /**
     * Login de usuario
     */
    public function login(LoginRequest $request)
    {
        DB::beginTransaction();

        try {
            $credentials = $request->validated();

            // Desencriptar password
            $passwordDesencriptada = $this->rsaService->desencriptarPassword($credentials['password']);
            if (!$passwordDesencriptada) {
                throw new \Exception('Contraseña en formato inválido', 400);
            }

            // Buscar usuario
            $usuario = Usuario::porNumeroIdentificacion($credentials['numero_identificacion'])->first();
            if (!$usuario) {
                throw new \Exception('Usuario no registrado', 401);
            }

            // Verificar estado
            if ($usuario->estaBloqueado()) {
                $minutosRestantes = ceil($usuario->tiempoRestanteBloqueo() / 60);
                throw new \Exception("Usuario bloqueado. Intente en {$minutosRestantes} minutos", 401);
            }

            if (!$usuario->estaActivo()) {
                throw new \Exception('Usuario no activo', 401);
            }

            // Verificar password
            if (!$usuario->verificarPassword($passwordDesencriptada)) {
                $usuario->incrementarIntentosFallidos();
                DB::commit();

                $intentosRestantes = config('clave_privada.numero_intentos_error_password') - $usuario->failed_password_attempts;

                if ($intentosRestantes <= 0) {
                    $minutosBloqueo = ceil(config('clave_privada.tiempo_bloqueo_error_password') / 60);
                    $mensaje = "Contraseña inválida, usuario bloqueado por {$minutosBloqueo} minutos";
                } else {
                    $mensaje = "Contraseña inválida, le quedan {$intentosRestantes} intentos";
                }

                return response()->json([
                    'estado' => 'ERR',
                    'mensaje' => $mensaje
                ], 401);
            }

            // Login exitoso
            $usuario->resetearIntentosFallidos();
            $this->cerrarSesionesActivas($usuario->id);

            $sesion = $this->crearNuevaSesion($usuario, $request);
            $token = $this->jwtService->crearToken($usuario, $sesion, $request->ip());

            $menuResultado = $this->menuService->obtenerMenuUsuario($usuario->id);
            $menu = $menuResultado['estado'] === 'OK' ? $menuResultado['menu'] : [];

            DB::commit();

            return response()->json([
                'estado' => 'OK',
                'resultado' => [
                    'sesion_id' => $sesion->id,
                    'usuario_id' => $usuario->id,
                    'nombre_completo' => $usuario->nombre_completo,
                    'email' => $usuario->email,
                    'token' => $token,
                    'duracion' => config('clave_privada.expiracion_jwt'),
                    'refresh_token' => $sesion->token_refresco,
                    'menu' => $menu,
                ]
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en login: ' . $e->getMessage());

            return response()->json([
                'estado' => 'ERR',
                'mensaje' => $e->getMessage()
            ], $e->getCode() >= 400 ? $e->getCode() : 500);
        }
    }

    /**
     * Cerrar sesiones activas
     */
    private function cerrarSesionesActivas(int $usuarioId): bool
    {
        return Sesion::where('usuario_id', $usuarioId)->delete() > 0;
    }

    /**
     * Crear nueva sesión
     */
    private function crearNuevaSesion(Usuario $usuario, Request $request): Sesion
    {
        $infoCliente = $this->detectorService->obtenerInformacionCliente($request);

        return Sesion::create([
            'usuario_id' => $usuario->id,
            'token_refresco' => bin2hex(random_bytes(32)),
            'ip_conexion' => $infoCliente['ip_conexion'],
            'user_agent' => $infoCliente['user_agent'],
            'dispositivo' => $infoCliente['dispositivo'],
            'sistema_operativo' => $infoCliente['sistema_operativo'],
            'navegador' => $infoCliente['navegador'],
            'es_movil' => $infoCliente['es_movil'],
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request, int $idUsuario)
    {
        try {
            Sesion::where('usuario_id', $idUsuario)->delete();

            return response()->json([
                'estado' => 'OK',
                'mensaje' => 'Sesión cerrada correctamente'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error en logout: ' . $e->getMessage());

            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Error al cerrar sesión'
            ], 500);
        }
    }

    /**
     * Verificar token (ping)
     */
    public function ping()
    {
        return response()->json([
            'estado' => 'OK',
            'mensaje' => 'Token válido',
            'resultado' => [
                'valido' => true,
                'timestamp' => time()
            ]
        ], 200);
    }
}