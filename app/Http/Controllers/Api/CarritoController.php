<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SesionChat;
use App\Models\Producto;

class CarritoController extends Controller
{
    private function obtenerSesion(Request $request): SesionChat
{
    $idSesion = $request->header('X-Session-Id');

    // Si viene un ID de sesión, intentamos usarlo
    if ($idSesion) {
        $sesion = SesionChat::where('id_sesion', $idSesion)->first();
        if ($sesion) {
            return $sesion;
        }
    }

    // Si no viene o no existe, creamos nueva sesión
    return SesionChat::create([
        'id_usuario'    => optional($request->user('sanctum'))->id_usuario,
        'estado'        => 'activa',
        'contexto_json' => ['carrito' => []]
    ]);
}

    public function index(Request $request)
    {
        $sesion = $this->obtenerSesion($request);
        return response()->json($sesion->contexto_json['carrito'] ?? []);
    }

    public function agregar(Request $request)
    {
        $request->validate([
            'id_producto' => 'required|integer|exists:productos,id_producto',
            'cantidad'    => 'required|integer|min:1'
        ]);

        $sesion = $this->obtenerSesion($request);
        $producto = Producto::findOrFail($request->id_producto);

        $contexto = $sesion->contexto_json ?? ['carrito' => []];

        $contexto['carrito'][] = [
            'id_producto'         => $producto->id_producto,
            'descripcion_tecnica' => $producto->nombre,
            'cantidad'            => $request->cantidad,
            'precio_unitario'     => $producto->precio_base
        ];

        $sesion->contexto_json = $contexto;
        $sesion->save();

        return response()->json($contexto['carrito']);
    }

    public function eliminar(Request $request, $idProducto)
    {
        $sesion = $this->obtenerSesion($request);

        $contexto = $sesion->contexto_json ?? ['carrito' => []];

        $contexto['carrito'] = array_values(array_filter(
            $contexto['carrito'],
            fn($item) => $item['id_producto'] != $idProducto
        ));

        $sesion->contexto_json = $contexto;
        $sesion->save();

        return response()->json($contexto['carrito']);
    }

    public function limpiar(Request $request)
    {
        $sesion = $this->obtenerSesion($request);

        $sesion->contexto_json = ['carrito' => []];
        $sesion->save();

        return response()->json([]);
    }

    public function actualizar(Request $request)
        {
            $request->validate([
                'id_producto' => 'required|integer',
                'cantidad'    => 'required|integer|min:1'
            ]);

            $sesion = $this->obtenerSesion($request);
            $contexto = $sesion->contexto_json ?? ['carrito' => []];

            foreach ($contexto['carrito'] as &$item) {
                if ($item['id_producto'] == $request->id_producto) {
                    $item['cantidad'] = $request->cantidad;
                    break;
                }
            }

            $sesion->contexto_json = $contexto;
            $sesion->save();

            return response()->json($contexto['carrito']);
            }
}