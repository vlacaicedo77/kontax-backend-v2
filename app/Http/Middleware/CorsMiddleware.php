<?php
// app/Http/Middleware/CorsMiddleware.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CorsMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Headers para CORS
        $headers = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Origin, X-Requested-With, Content-Type, Accept, X-Custom-Information, Authorization, X-Requested-With, X-CSRF-TOKEN',
            'Access-Control-Expose-Headers' => 'Authorization, X-New-Access-Token',
            'Access-Control-Allow-Credentials' => 'true',
            'Access-Control-Max-Age' => '86400',
        ];

        // Si es una solicitud OPTIONS, retornar respuesta inmediata
        if ($request->isMethod('OPTIONS')) {
            return response()->json(['message' => 'OK'], 200, $headers);
        }

        // Pasar la solicitud al siguiente middleware
        $response = $next($request);

        // Agregar headers CORS a la respuesta
        foreach ($headers as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }
}