<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\OrdenPago;
use App\Models\Inventario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PagoService
{
    protected FacturaService $facturaService;
    protected AuditoriaService $auditoriaService;

    public function __construct(
        FacturaService $facturaService,
        AuditoriaService $auditoriaService
    ) {
        $this->facturaService   = $facturaService;
        $this->auditoriaService = $auditoriaService;
    }

    public function procesar(int $usuarioId, int $idPedido, string $metodoPago)
    {
        return DB::transaction(function () use ($usuarioId, $idPedido, $metodoPago) {

            if (!$usuarioId) {
                throw new \Exception('Usuario no autenticado.');
            }

            $pedido = Pedido::with('cotizacion.detalles')
                ->lockForUpdate()
                ->findOrFail($idPedido);

            if ($pedido->cotizacion->id_usuario !== $usuarioId) {
                throw new \Exception(
                    'No puedes procesar el pago de un pedido que no te pertenece.'
                );
            }

            if ($pedido->estado !== Pedido::ESTADO_PENDIENTE_PAGO) {
                throw new \Exception(
                    'Solo pedidos pendientes de pago pueden procesarse.'
                );
            }

            if (
                OrdenPago::where('id_pedido', $pedido->id_pedido)
                    ->where('estado', OrdenPago::ESTADO_APROBADO)
                    ->exists()
            ) {
                throw new \Exception('Este pedido ya fue pagado.');
            }

            $estadoInicial = $metodoPago === OrdenPago::METODO_TRANSFERENCIA
                ? OrdenPago::ESTADO_PROCESANDO
                : OrdenPago::ESTADO_APROBADO;

            $ordenPago = OrdenPago::create([
                'id_pedido'       => $pedido->id_pedido,
                'estado'          => $estadoInicial,
                'total'           => $pedido->cotizacion->total,
                'metodo_pago'     => $metodoPago,
                'referencia_pago' => strtoupper(Str::random(12))
            ]);

            $this->auditoriaService->registrar(
                'orden_pago',
                $ordenPago->id_orden_pago,
                'crear',
                null,
                $ordenPago->toArray(),
                $usuarioId
            );

            if ($estadoInicial === OrdenPago::ESTADO_APROBADO) {
                $this->finalizarPago($pedido, $ordenPago, $usuarioId);
            }

            return $ordenPago;
        });
    }

    public function aprobarTransferencia(int $usuarioId, int $idOrdenPago)
    {
        return DB::transaction(function () use ($usuarioId, $idOrdenPago) {

            if (!$usuarioId) {
                throw new \Exception('Usuario no autenticado.');
            }

            $ordenPago = OrdenPago::with('pedido.cotizacion.detalles')
                ->lockForUpdate()
                ->findOrFail($idOrdenPago);

            if ($ordenPago->estado !== OrdenPago::ESTADO_PROCESANDO) {
                throw new \Exception(
                    'Esta orden no está en estado procesando.'
                );
            }

            $ordenPago->estado = OrdenPago::ESTADO_APROBADO;
            $ordenPago->save();

            $pedido = $ordenPago->pedido;

            $this->finalizarPago($pedido, $ordenPago, $usuarioId);

            return $ordenPago;
        });
    }

   private function finalizarPago(Pedido $pedido, OrdenPago $ordenPago, int $usuarioId)
{
    foreach ($pedido->cotizacion->detalles as $detalle) {

        //Eliminamos filtro por sucursal
        $inventario = Inventario::where('id_producto', $detalle->id_producto)
            ->lockForUpdate()
            ->first();

        if (!$inventario) {
            throw new \Exception(
                "Inventario no encontrado para producto ID: " . $detalle->id_producto
            );
        }

        if ($inventario->stock < $detalle->cantidad) {
            throw new \Exception(
                'Stock insuficiente para producto ID: ' .
                $detalle->id_producto
            );
        }

        $antes = $inventario->toArray();

        $inventario->stock -= $detalle->cantidad;
        $inventario->save();

        $this->auditoriaService->registrar(
            'inventario',
            $inventario->id_inventario,
            'actualizar',
            $antes,
            $inventario->fresh()->toArray(),
            $usuarioId
        );
    }

    $estadoAnterior = $pedido->toArray();

    $pedido->estado = Pedido::ESTADO_PAGADO;
    $pedido->save();

    $this->auditoriaService->registrar(
        'pedidos',
        $pedido->id_pedido,
        'pago_registrado',
        $estadoAnterior,
        $pedido->fresh()->toArray(),
        $usuarioId
    );

    $factura = $this->facturaService->generarFactura($pedido);

    $this->auditoriaService->registrar(
        'facturas',
        $factura->id_factura,
        'factura_generada',
        null,
        $factura->toArray(),
        $usuarioId
    );
}
}