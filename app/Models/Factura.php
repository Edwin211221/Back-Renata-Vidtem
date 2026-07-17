<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    protected $table = 'facturas';
    protected $primaryKey = 'id_factura';
    public $timestamps = false;

    protected $fillable = [
        'id_pedido',
        'numero_factura',
        'fecha_emision',
        'total',
        'ruta_pdf'
    ];

    protected $casts = [
        'fecha_emision' => 'datetime',
        'total' => 'decimal:2'
    ];

    public function pedido()
    {
        return $this->belongsTo(
            Pedido::class,
            'id_pedido',
            'id_pedido'
        );
    }
}