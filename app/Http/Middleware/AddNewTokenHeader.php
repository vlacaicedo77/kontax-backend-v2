<?php
// app/Http/Middleware/AddNewTokenHeader.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddNewTokenHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->has('nuevo_token')) {
            $response->headers->set('X-New-Access-Token', $request->nuevo_token);
        }

        return $response;
    }
}