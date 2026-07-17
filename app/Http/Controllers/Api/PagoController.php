<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PagoService;

class PagoController extends Controller
{
    protected PagoService $pagoService;

    public function __construct(PagoService $pagoService)
    {
        $this->pagoService = $pagoService;
    }

    public function procesar(Request $request)
    {
        $usuario = auth('sanctum')->user();

        if (!$usuario) {
            return response()->json([
                'error' => 'No autenticado.'
            ], 401);
        }

        $request->validate([
            'id_pedido'   => 'required|exists:pedidos,id_pedido',
            'metodo_pago' => 'required|in:tarjeta,transferencia,efectivo'
        ]);

        $ordenPago = $this->pagoService->procesar(
            $usuario->id_usuario,
            $request->id_pedido,
            $request->metodo_pago
        );

        $pedido = $ordenPago
            ->pedido()
            ->with(['factura'])
            ->first();

        $facturaUrl = null;

        if ($pedido && $pedido->factura) {
            $facturaUrl = url("/api/facturas/{$pedido->factura->id_factura}/descargar");
        }

        return response()->json([
            'mensaje'      => 'Pago procesado correctamente.',
            'orden_pago'   => $ordenPago,
            'pedido'       => $pedido,
            'factura_url'  => $facturaUrl
        ]);
    }

    public function aprobarTransferencia(Request $request, $idOrdenPago)
    {
        $usuario = auth('sanctum')->user();

        if (!$usuario) {
            return response()->json([
                'error' => 'No autenticado.'
            ], 401);
        }

        $ordenPago = $this->pagoService->aprobarTransferencia(
            $usuario->id_usuario,
            $idOrdenPago
        );

        $pedido = $ordenPago
            ->pedido()
            ->with(['factura'])
            ->first();

        $facturaUrl = null;

        if ($pedido && $pedido->factura) {
            $facturaUrl = url("/api/facturas/{$pedido->factura->id_factura}/descargar");
        }

        return response()->json([
            'mensaje'      => 'Transferencia aprobada correctamente.',
            'orden_pago'   => $ordenPago,
            'pedido'       => $pedido,
            'factura_url'  => $facturaUrl
        ]);
    }
}