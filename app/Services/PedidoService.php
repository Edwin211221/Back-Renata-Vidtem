<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\Cotizacion;
use App\Models\DetallePedido;
use Illuminate\Support\Facades\DB;

class PedidoService
{
    protected AuditoriaService $auditoriaService;

    public function __construct(AuditoriaService $auditoriaService)
    {
        $this->auditoriaService = $auditoriaService;
    }

    public function crearDesdeCotizacion(
        int $usuarioId,
        int $idCotizacion,
        int $idSucursal,
        string $tipoEnvio,
        ?string $ciudad = null,
        ?string $direccion = null
    ) {

        return DB::transaction(function () use (
            $usuarioId,
            $idCotizacion,
            $idSucursal,
            $tipoEnvio,
            $ciudad,
            $direccion
        ) {

            if (!$usuarioId) {
                throw new \Exception('Usuario no autenticado.');
            }

            $cotizacion = Cotizacion::with('detalles')
                ->lockForUpdate()
                ->findOrFail($idCotizacion);

            if ($cotizacion->id_usuario !== $usuarioId) {
                throw new \Exception(
                    'No puedes generar un pedido desde una cotización que no te pertenece.'
                );
            }

            if ($cotizacion->estado !== 'confirmada') {
                throw new \Exception(
                    'Solo se pueden generar pedidos desde cotizaciones confirmadas.'
                );
            }

            if (Pedido::where('id_cotizacion', $idCotizacion)->exists()) {
                throw new \Exception(
                    'Ya existe un pedido para esta cotización.'
                );
            }

            $pedido = Pedido::create([
                'id_cotizacion'     => $idCotizacion,
                'id_sucursal'       => $idSucursal,
                'estado'            => Pedido::ESTADO_PENDIENTE_PAGO,
                'tipo_envio'        => $tipoEnvio,
                'ciudad_destino'    => $ciudad,
                'direccion_entrega' => $direccion
            ]);

            foreach ($cotizacion->detalles as $detalle) {

                DetallePedido::create([
                    'id_pedido'           => $pedido->id_pedido,
                    'id_producto'         => $detalle->id_producto,
                    'descripcion_tecnica' => $detalle->descripcion_tecnica,
                    'cantidad'            => $detalle->cantidad,
                    'precio_unitario'     => $detalle->precio_unitario,
                    'subtotal'            => $detalle->subtotal
                ]);
            }

            $this->auditoriaService->registrar(
                'pedidos',
                $pedido->id_pedido,
                'crear',
                null,
                $pedido->toArray(),
                $usuarioId
            );

            return $pedido;
        });
    }
}