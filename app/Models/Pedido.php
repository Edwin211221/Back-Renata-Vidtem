<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $table = 'pedidos';
    protected $primaryKey = 'id_pedido';
    public $timestamps = false;

    protected $fillable = [
        'id_cotizacion',
        'id_sucursal',
        'estado',
        'tipo_envio',
        'ciudad_destino',
        'direccion_entrega'
    ];

    public const ESTADO_PENDIENTE         = 'pendiente';
    public const ESTADO_PENDIENTE_PAGO    = 'pendiente_pago';
    public const ESTADO_PAGADO            = 'pagado';
    public const ESTADO_EN_PROCESO        = 'en_proceso';
    public const ESTADO_ENVIADO           = 'enviado';
    public const ESTADO_ENTREGADO         = 'entregado';
    public const ESTADO_CANCELADO         = 'cancelado';


    public function cotizacion()
    {
        return $this->belongsTo(
            Cotizacion::class,
            'id_cotizacion',
            'id_cotizacion'
        );
    }

    public function usuario()
    {
        return $this->cotizacion->usuario();
    }

    public function detalles()
    {
        return $this->hasMany(
            DetallePedido::class,
            'id_pedido',
            'id_pedido'
        );
    }

    public function ordenPago()
    {
        return $this->hasOne(
            OrdenPago::class,
            'id_pedido',
            'id_pedido'
        );
    }

    public function factura()
    {
        return $this->hasOne(
            Factura::class,
            'id_pedido',
            'id_pedido'
        );
    }
}