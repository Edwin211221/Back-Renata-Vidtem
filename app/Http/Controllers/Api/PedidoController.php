<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PedidoService;
use App\Models\Pedido;
use App\Http\Requests\ProcesarPagoRequest;
use App\Http\Requests\CrearPedidoRequest;

class PedidoController extends Controller
{
    protected $pedidoService;

    public function __construct(PedidoService $pedidoService)
    {
        $this->pedidoService = $pedidoService;
    }

    public function crear(CrearPedidoRequest $request)
    {
        try {

            $pedido = $this->pedidoService->crearDesdeCotizacion(
            $request->id_cotizacion,
            $request->id_sucursal,
            $request->tipo_envio,
            $request->ciudad_destino,
            $request->direccion_entrega
            );

            return response()->json([
                'message' => 'Pedido creado correctamente.',
                'pedido'  => $pedido
                ], 201);

                } catch (\Exception $e) {

                return response()->json([
                'message' => $e->getMessage()
                ], 422);
            }
    }

    public function pagar(ProcesarPagoRequest $request, $id)
{
    try {

        $pedido = Pedido::findOrFail($id);

        $pedidoPagado = $this->pedidoService->procesarPago(
            $pedido,
            $request->metodo_pago
        );

        return response()->json([
            'message' => 'Pago procesado correctamente.',
            'pedido'  => $pedidoPagado
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'message' => $e->getMessage()
        ], 422);
    }
}

    public function mostrar($id)
    {
        $pedido = Pedido::with([
            'cotizacion.detalles',
            'detalles',
            'ordenPago',
            'factura'
        ])->findOrFail($id);

        return response()->json($pedido);
    }
}