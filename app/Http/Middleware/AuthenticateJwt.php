<?php
// app/Http/Middleware/AuthenticateJwt.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\JwtService;
use App\Models\Sesion;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AuthenticateJwt
{
    private JwtService $jwtService;

    public function __construct(JwtService $jwtService)
    {
        $this->jwtService = $jwtService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Extraer token del header
        $token = $this->extraerToken($request);

        if (!$token) {
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Token no proporcionado'
            ], 401);
        }

        // 2. Validar token
        $validacion = $this->jwtService->validarToken($token);

        if (!$validacion['valido']) {
            // Token expirado o inválido
            return $this->manejarTokenInvalido($validacion['mensaje'], $token, $request, $next);
        }

        $payload = $validacion['payload'];

        // Verificar datos mínimos en payload
        if (!isset($payload['sub']) || !isset($payload['sid'])) {
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Token con estructura inválida'
            ], 401);
        }

        // 3. Verificar sesión en BD
        $sesion = Sesion::find($payload['sid']);

        if (!$sesion || $sesion->usuario_id != $payload['sub']) {
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Sesión no encontrada'
            ], 401);
        }

        // 4. Verificar inactividad
        if (!$sesion->estaActiva()) {
            $sesion->delete();
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Sesión cerrada por inactividad'
            ], 401);
        }

        // 5. Obtener usuario
        $usuario = Usuario::find($payload['sub']);

        if (!$usuario) {
            $sesion->delete();
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Usuario no encontrado'
            ], 401);
        }

        if (!$usuario->estaActivo()) {
            $sesion->delete();
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Usuario no activo'
            ], 401);
        }

        // 6. Actualizar actividad
        $sesion->actualizarActividad();

        // 7. Adjuntar usuario a request (¡IMPORTANTE!) (comentado porque daba problemas en los GET)
        /*$request->merge([
            'usuario' => $usuario,
            'sesion_payload' => $payload,
            'sesion' => $sesion
        ]);*/
        // En su reemplazo va esto, como atributos
        $request->attributes->set('usuario', $usuario);
        $request->attributes->set('sesion_payload', $payload);
        $request->attributes->set('sesion', $sesion);

        // 8. Renovar token si es necesario
        $nuevoToken = $this->jwtService->renovarTokenSiEsNecesario(
            $token,
            $usuario,
            $sesion,
            $request->ip()
        );

        if ($nuevoToken) {
            //$request->merge(['nuevo_token' => $nuevoToken]);
            $request->attributes->set('nuevo_token', $nuevoToken);
        }

        return $next($request);
    }

    /**
     * Extraer token del header Authorization
     */
    private function extraerToken(Request $request): ?string
    {
        $authorizationHeader = $request->header('Authorization');

        if (!$authorizationHeader) {
            return null;
        }

        if (str_starts_with($authorizationHeader, 'Bearer ')) {
            return substr($authorizationHeader, 7);
        }

        return $authorizationHeader;
    }

    /**
     * Manejar token inválido
     */
    private function manejarTokenInvalido(string $mensaje, string $token, Request $request, Closure $next): Response
    {
        // Si es token expirado, verificamos si podemos permitir ciertas operaciones
        if ($mensaje === 'Token expirado') {
            return $this->manejarTokenExpirado($token, $request, $next);
        }

        return response()->json([
            'estado' => 'ERR',
            'mensaje' => 'Token inválido'
        ], 401);
    }

    /**
     * Manejar token expirado
     */
    private function manejarTokenExpirado(string $token, Request $request, Closure $next): Response
    {
        // Decodificar payload aunque esté expirado
        $payload = $this->jwtService->decodificarToken($token);

        if (!$payload || !isset($payload['sub']) || !isset($payload['sid'])) {
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Token expirado e inválido'
            ], 401);
        }

        // Verificar si la sesión aún está activa en BD
        $sesion = Sesion::find($payload['sid']);

        if (!$sesion || $sesion->usuario_id != $payload['sub']) {
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Sesión no encontrada'
            ], 401);
        }

        // Verificar inactividad
        if (!$sesion->estaActiva()) {
            $sesion->delete();
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Sesión expirada por inactividad'
            ], 401);
        }

        // Obtener usuario
        $usuario = Usuario::find($payload['sub']);

        if (!$usuario || !$usuario->estaActivo()) {
            $sesion->delete();
            return response()->json([
                'estado' => 'ERR',
                'mensaje' => 'Usuario no encontrado o no activo'
            ], 401);
        }

        // Sesión aún activa, actualizar actividad
        $sesion->actualizarActividad();

        // Adjuntar datos a la request (¡ESTO ES LO QUE FALTA!) (COmentado porque daba conflicto en los GET)
        /*$request->merge([
            'usuario' => $usuario, // ← ESTA LÍNEA ES CRÍTICA
            'sesion_payload' => $payload,
            'token_expirado_permitido' => true
        ]);*/

        $request->attributes->set('usuario', $usuario);
        $request->attributes->set('sesion_payload', $payload);
        $request->attributes->set('sesion', $sesion);

        // Continuar con la siguiente middleware/controlador
        return $next($request);
    }

    /**
     * Verificar si la sesión está activa en BD
     */
    /*private function verificarSesionActiva(array $payload): bool
    {
        if (!isset($payload['sub']) || !isset($payload['sid'])) {
            return false;
        }

        return Sesion::where('id', $payload['sid'])
            ->where('usuario_id', $payload['sub'])
            ->exists();
    }*/

    /**
     * Verificar si la sesión ha expirado por inactividad
     */
    /*private function sesionExpiradaPorInactividad(array $payload): bool
    {
        $sesion = Sesion::find($payload['sid']);

        if (!$sesion) {
            return true;
        }

        return !$sesion->estaActiva();
    }*/

    /**
     * Actualizar actividad de sesión
     */
    /*private function actualizarActividadSesion(int $sesionId): void
    {
        try {
            Sesion::where('id', $sesionId)
                ->update(['fecha_ultima_actividad' => Carbon::now()]);
        } catch (\Exception $e) {
            Log::error('Error actualizando actividad de sesión: ' . $e->getMessage());
        }
    }*/

    /**
     * Renovar token si es necesario
     */
    /*private function renovarTokenSiEsNecesario(Request $request, Usuario $usuario, array $payload, string $token): void
    {
        $sesion = Sesion::find($payload['sid']);

        if ($sesion) {
            $nuevoToken = $this->jwtService->renovarTokenSiEsNecesario(
                $token,
                $usuario,
                $sesion,
                $request->ip()
            );

            if ($nuevoToken) {
                // Agregar nuevo token al header de respuesta
                $request->merge(['nuevo_token' => $nuevoToken]);
            }
        }
    }*/
}
