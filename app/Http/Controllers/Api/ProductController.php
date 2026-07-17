<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Producto;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::with('categoria')
            ->where('activo', 1);

        if ($request->has('categoria')) {
            $query->where('id_categoria', $request->categoria);
        }

        $productos = $query->get();

        return response()->json($productos);
    }
}