<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\RenataService;

class RenataController extends Controller
{
    protected RenataService $renataService;

    public function __construct(RenataService $renataService)
    {
        $this->renataService = $renataService;
    }

    public function chat(Request $request)
    {
        $request->validate([
            'mensaje'    => 'required|string|max:1000',
            'session_id' => 'nullable|integer',
        ]);

        $usuario = auth('sanctum')->user();
        $idUsuario = $usuario ? $usuario->id_usuario : null;

        $idSesion = $request->session_id ?? $request->id_sesion ?? null;

        $resultado = $this->renataService->procesarMensaje(
            $request->mensaje,
            $idUsuario,
            $idSesion
        );

        /*
         * 🔥 Si el service ya devolvió estructura plana (mensaje + id_pedido)
         * simplemente la retornamos.
         */

        if (!isset($resultado['respuesta'])) {

            return response()->json([
                'session_id'       => $resultado['session_id'] ?? null,
                'respuesta'        => $resultado['mensaje'] ?? null,
                'redirect_to_pago' => $resultado['redirect_to_pago'] ?? false,
                'id_pedido'        => $resultado['id_pedido'] ?? null
            ]);
        }

        /*
         * 🔥 Caso normal (texto simple)
         */

        return response()->json([
            'session_id' => $resultado['session_id'],
            'respuesta'  => $resultado['respuesta']
        ]);
    }
}