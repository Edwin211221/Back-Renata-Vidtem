<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CotizacionController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\FacturaController;
use App\Http\Controllers\Api\RenataController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\Api\CarritoController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/renata/chat', [RenataController::class, 'chat']);
    //->middleware('auth:sanctum');
Route::get('/productos', [ProductController::class, 'index']);
Route::get('/categorias', [CategoriaController::class, 'index']);

Route::get('/carrito', [CarritoController::class, 'index']);
    Route::post('/carrito/agregar', [CarritoController::class, 'agregar']);
    Route::delete('/carrito/{id}', [CarritoController::class, 'eliminar']);
    Route::delete('/carrito', [CarritoController::class, 'limpiar']);
    Route::put('/carrito/actualizar', [CarritoController::class, 'actualizar']);

    Route::post('/pagos/procesar', [PagoController::class, 'procesar']);

Route::get('/facturas/{id}/descargar', [FacturaController::class, 'descargar']);

//admin
Route::middleware(['auth:sanctum', 'admin'])->get('/admin-test', function () {
    return response()->json(['ok' => 'Eres admin']);
});
Route::middleware(['auth:sanctum', 'admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/dashboard', [\App\Http\Controllers\Api\AdminController::class, 'dashboard']);

        Route::get('/productos', [\App\Http\Controllers\Api\AdminController::class, 'productos']);
        Route::post('/productos', [\App\Http\Controllers\Api\AdminController::class, 'crearProducto']);
        Route::put('/productos/{id}', [\App\Http\Controllers\Api\AdminController::class, 'actualizarProducto']);
        Route::delete('/productos/{id}', [\App\Http\Controllers\Api\AdminController::class, 'eliminarProducto']);

        Route::get('/pedidos', [\App\Http\Controllers\Api\AdminController::class, 'pedidos']);

        Route::get('/inventario', [\App\Http\Controllers\Api\AdminController::class, 'inventario']);
        Route::put('/inventario/{id}', [\App\Http\Controllers\Api\AdminController::class, 'actualizarInventario']);

});


Route::middleware('auth:sanctum')->group(function () {


    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/perfil', function (Request $request) {
        return $request->user();
    });

    


    Route::post('/pagos/procesar', [PagoController::class, 'procesar']);
    Route::post('/pagos/aprobar/{id}', [PagoController::class, 'aprobarTransferencia']);



    Route::post('/cotizaciones', [CotizacionController::class, 'crear']);
    Route::post('/cotizaciones/{id}/detalles', [CotizacionController::class, 'agregarDetalle']);
    Route::get('/cotizaciones/{id}', [CotizacionController::class, 'mostrar']);
    Route::post('/cotizaciones/{id}/confirmar', [CotizacionController::class, 'confirmar']);


    Route::post('/pedidos', [PedidoController::class, 'crear']);
    Route::post('/pedidos/{id}/pagar', [PedidoController::class, 'pagar']);
    Route::get('/pedidos/{id}', [PedidoController::class, 'mostrar']);

    //Route::get('/facturas/{id}/descargar', [FacturaController::class, 'descargar']);

});