<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Producto;
use App\Models\Pedido;
use App\Models\Inventario;
use App\Models\Usuario;

class AdminController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    public function dashboard()
    {
        return response()->json([
            'total_productos' => Producto::count(),
            'total_pedidos'   => Pedido::count(),
            'total_pagados'   => Pedido::where('estado', Pedido::ESTADO_PAGADO)->count(),
            'total_clientes'  => Usuario::whereHas('rol', function ($q) {
                $q->where('nombre', 'cliente');
            })->count()
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PRODUCTOS
    |--------------------------------------------------------------------------
    */

    public function productos()
    {
        return Producto::with('categoria')->get();
    }

    public function crearProducto(Request $request)
    {
        $request->validate([
            'id_categoria' => 'required|exists:categorias,id_categoria',
            'codigo'       => 'required|string|max:50',
            'nombre'       => 'required|string|max:150',
            'descripcion'  => 'nullable|string',
            'tipo_producto'=> 'required|string',
            'precio_base'  => 'required|numeric|min:0.01',
            'activo'       => 'required|boolean'
        ]);

        $producto = Producto::create($request->all());

        return response()->json($producto, 201);
    }

    public function actualizarProducto(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);

        $producto->update($request->all());

        return response()->json($producto);
    }

    public function eliminarProducto($id)
    {
        $producto = Producto::findOrFail($id);

        $producto->delete();

        return response()->json([
            'message' => 'Producto eliminado correctamente.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PEDIDOS
    |--------------------------------------------------------------------------
    */

    public function pedidos()
    {
        return Pedido::with([
            'cotizacion.usuario',
            'detalles',
            'ordenPago',
            'factura'
        ])->get();

        return $pedidos->map(function ($pedido) {

        $pedido->factura_url = $pedido->factura
            ? url('/' . $pedido->factura->ruta_pdf)
            : null;

        return $pedido;
    });
    }

    /*
    |--------------------------------------------------------------------------
    | INVENTARIO
    |--------------------------------------------------------------------------
    */

    public function inventario()
    {
        return Inventario::with('producto')->get();
    }

    public function actualizarInventario(Request $request, $id)
    {
        $request->validate([
            'stock' => 'required|integer|min:0',
            'stock_minimo' => 'required|integer|min:0'
        ]);

        $inventario = Inventario::findOrFail($id);

        $inventario->update([
            'stock' => $request->stock,
            'stock_minimo' => $request->stock_minimo
        ]);

        return response()->json($inventario);
    }
}