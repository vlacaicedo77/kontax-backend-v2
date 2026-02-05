<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait HasAuthenticatedUser
{
    /**
     * Obtener usuario autenticado desde atributos del request
     */
    protected function getAuthUser(Request $request)
    {
        return $request->attributes->get('usuario');
    }

    /**
     * Obtener ID del usuario autenticado
     */
    protected function getAuthUserId(Request $request): ?int
    {
        $usuario = $this->getAuthUser($request);
        return $usuario ? $usuario->id : null;
    }

    /**
     * Obtener payload de sesión JWT
     */
    protected function getSessionPayload(Request $request): ?array
    {
        return $request->attributes->get('sesion_payload');
    }

    /**
     * Verificar si el token estaba expirado pero fue permitido
     */
    protected function isTokenExpiredButAllowed(Request $request): bool
    {
        return (bool) $request->attributes->get('token_expirado_permitido', false);
    }

    /**
     * Obtener datos básicos del usuario para logs o respuestas
     */
    protected function getAuthUserInfo(Request $request): array
    {
        $usuario = $this->getAuthUser($request);

        if (!$usuario) {
            return ['autenticado' => false];
        }

        return [
            'autenticado' => true,
            'id' => $usuario->id,
            'numero_identificacion' => $usuario->numero_identificacion,
            'nombre_completo' => $usuario->nombre_completo,
            'email' => $usuario->email
        ];
    }
}