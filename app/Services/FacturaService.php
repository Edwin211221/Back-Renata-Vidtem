<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Pedido;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class FacturaService
{
    public function generarFactura(Pedido $pedido)
    {
        $pedido->load('cotizacion.detalles');

        $cotizacion = $pedido->cotizacion;

        $numeroFactura = $this->generarNumeroFactura($pedido);

        $factura = Factura::create([
            'id_pedido'      => $pedido->id_pedido,
            'numero_factura' => $numeroFactura,
            'fecha_emision'  => now(),
            'total'          => $cotizacion->total,
            'ruta_pdf'       => null
        ]);

        $pdf = Pdf::loadView('facturas.pdf', [
            'pedido'     => $pedido,
            'cotizacion' => $cotizacion,
            'factura'    => $factura
        ]);

        $ruta = "facturas/{$numeroFactura}.pdf";

        Storage::disk('public')->put($ruta, $pdf->output());

        $factura->ruta_pdf = $ruta;
        $factura->save();

        return $factura;
    }

    private function generarNumeroFactura(Pedido $pedido)
    {
        return 'FAC-' . now()->format('YmdHis') . '-' . $pedido->id_pedido;
    }
}