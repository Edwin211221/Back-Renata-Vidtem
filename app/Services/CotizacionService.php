<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use Illuminate\Support\Facades\DB;

class CotizacionService
{
    public function crear($usuario)
    {
        return Cotizacion::create([
            'id_usuario' => $usuario->id_usuario,
            'estado' => 'borrador',
            'total' => 0
        ]);
    }

    public function agregarDetalle($usuario, $idCotizacion, $data)
    {
        return DB::transaction(function () use ($usuario, $idCotizacion, $data) {

            $cotizacion = Cotizacion::where('id_cotizacion', $idCotizacion)
                ->where('id_usuario', $usuario->id_usuario)
                ->firstOrFail();

            if ($cotizacion->estado !== 'borrador') {
                throw new \Exception(
                    'No se pueden agregar detalles a una cotización confirmada o cancelada'
                );
            }

            $subtotal = $data['cantidad'] * $data['precio_unitario'];

            $detalle = DetalleCotizacion::create([
                'id_cotizacion' => $idCotizacion,
                'id_producto' => $data['id_producto'],
                'descripcion_tecnica' => $data['descripcion_tecnica'],
                'cantidad' => $data['cantidad'],
                'precio_unitario' => $data['precio_unitario'],
                'subtotal' => $subtotal
            ]);

            $cotizacion->recalcularTotal();

            return [
                'detalle' => $detalle,
                'total' => $cotizacion->total
            ];
        });
    }

    public function mostrar($usuario, $idCotizacion)
    {
        return Cotizacion::with('detalles')
            ->where('id_cotizacion', $idCotizacion)
            ->where('id_usuario', $usuario->id_usuario)
            ->firstOrFail();
    }

    public function confirmar(int $idCotizacion)
{
    return DB::transaction(function () use ($idCotizacion) {

        $cotizacion = Cotizacion::with('detalles')
            ->findOrFail($idCotizacion);

        if ($cotizacion->estado !== 'borrador') {
            throw new \Exception(
                'Solo cotizaciones en borrador pueden confirmarse.'
            );
        }

        if ($cotizacion->detalles->isEmpty()) {
            throw new \Exception(
                'No se puede confirmar una cotización sin productos.'
            );
        }

        $cotizacion->estado = 'confirmada';
        $cotizacion->save();

        return $cotizacion->fresh('detalles');
    });
}

}