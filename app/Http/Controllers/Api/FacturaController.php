<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Factura;
use Illuminate\Support\Facades\Storage;

class FacturaController extends Controller
{
    public function descargar($id)
    {
        $factura = Factura::findOrFail($id);

        return response()->file(
            storage_path('app/public/' . $factura->ruta_pdf)
        );
    }
}