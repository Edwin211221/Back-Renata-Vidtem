<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\CotizacionService;
use App\Http\Requests\AgregarDetalleRequest;

class CotizacionController extends Controller
{
    protected $cotizacionService;

    public function __construct(CotizacionService $cotizacionService)
    {
        $this->cotizacionService = $cotizacionService;
    }

    public function crear(Request $request)
    {
        $cotizacion = $this->cotizacionService
            ->crear($request->user());

        return response()->json($cotizacion, 201);
    }

    public function agregarDetalle(AgregarDetalleRequest $request, $idCotizacion)
    {
        $resultado = $this->cotizacionService
            ->agregarDetalle(
                $request->user(),
                $idCotizacion,
                $request->validated()
            );

        return response()->json($resultado, 201);
    }

    public function mostrar(Request $request, $idCotizacion)
    {
        $cotizacion = $this->cotizacionService
            ->mostrar($request->user(), $idCotizacion);

        return response()->json($cotizacion);
    }

    public function confirmar($id)
    {
        $cotizacion = $this->cotizacionService->confirmar($id);

        return response()->json([
            'message' => 'Cotización confirmada correctamente.',
            'cotizacion' => $cotizacion
    ]);
    }
}