<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = auth('sanctum')->user();

        if (!$usuario || !$usuario->rol || $usuario->rol->nombre !== 'admin') {
            return response()->json([
                'error' => 'No autorizado'
            ], 403);
        }

        return $next($request);
    }
}