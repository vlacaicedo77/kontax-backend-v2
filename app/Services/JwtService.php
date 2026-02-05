<?php
// app/Services/JwtService.php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Carbon\Carbon;
use App\Models\Usuario;
use App\Models\Sesion;

class JwtService
{
    private string $secretKey;
    private int $expiration;
    private string $algorithm;

    public function __construct()
    {
        $this->secretKey = config('clave_privada.clave_privada_jwt');
        $this->expiration = config('clave_privada.expiracion_jwt');
        $this->algorithm = 'HS256';
    }

    /**
     * Crear token JWT
     */
    public function crearToken(Usuario $usuario, Sesion $sesion, string $ipAddress): string
    {
        $payload = [
            'iss' => 'kontax-api', // Emisor
            'sub' => $usuario->id, // Subject (user ID)
            'sid' => $sesion->id, // Session ID
            'iat' => Carbon::now()->timestamp, // Issued at
            'exp' => Carbon::now()->addSeconds($this->expiration)->timestamp, // Expiration
            'jti' => $sesion->token_refresco, // JWT ID (refresh token)
            'ip' => $ipAddress, // IP del cliente
            'rol' => 'externo', // Rol del usuario
            'num' => $usuario->numero_identificacion, // Número identificación
            'nom' => $usuario->nombre_completo, // Nombre completo
            'ema' => $usuario->email, // Email
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    /**
     * Validar token JWT
     */
    public function validarToken(string $token): array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, $this->algorithm));

            return [
                'valido' => true,
                'payload' => (array) $decoded,
                'mensaje' => 'Token válido',
            ];
        } catch (\Firebase\JWT\ExpiredException $e) {
            return [
                'valido' => false,
                'payload' => null,
                'mensaje' => 'Token expirado',
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            return [
                'valido' => false,
                'payload' => null,
                'mensaje' => 'Token inválido',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Decodificar token (sin validar)
     */
    public function decodificarToken(string $token): ?array
    {
        try {
            // Separar las partes del token
            $parts = explode('.', $token);

            if (count($parts) !== 3) {
                return null;
            }

            // Decodificar el payload (parte 2)
            $payload = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1]));

            return json_decode($payload, true);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Renovar token si está próximo a expirar
     */
    public function renovarTokenSiEsNecesario(string $token, Usuario $usuario, Sesion $sesion, string $ipAddress): ?string
    {
        $payload = $this->decodificarToken($token);

        if (!$payload || !isset($payload['exp'])) {
            return null;
        }

        $tiempoParaExpiracion = $payload['exp'] - Carbon::now()->timestamp;
        $tiempoRenovacion = config('clave_privada.tiempo_renovacion_automatica', 300);

        if ($tiempoParaExpiracion < $tiempoRenovacion && $tiempoParaExpiracion > 0) {
            return $this->crearToken($usuario, $sesion, $ipAddress);
        }

        return null;
    }

    /**
     * Extraer información del payload
     */
    public function extraerInfoToken(string $token): ?array
    {
        $payload = $this->decodificarToken($token);

        if (!$payload) {
            return null;
        }

        return [
            'usuario_id' => $payload['sub'] ?? null,
            'sesion_id' => $payload['sid'] ?? null,
            'expira' => $payload['exp'] ?? null,
            'rol' => $payload['rol'] ?? null,
            'numero_identificacion' => $payload['num'] ?? null,
        ];
    }
}