<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    protected $table = 'inventario';
    protected $primaryKey = 'id_inventario';
    public $timestamps = true;

    protected $fillable = [
        'id_sucursal',
        'id_producto',
        'stock',
        'stock_minimo'
    ];

    public function producto()
    {
        return $this->belongsTo(
            \App\Models\Producto::class,
            'id_producto',
            'id_producto'
        );
    }
}