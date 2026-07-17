<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenPago extends Model
{
    protected $table = 'orden_pago';
    protected $primaryKey = 'id_orden_pago';
    public $timestamps = true;

    protected $fillable = [
        'id_pedido',
        'estado',
        'total',
        'metodo_pago',
        'referencia_pago'
    ];


    public const ESTADO_PENDIENTE   = 'pendiente';
    public const ESTADO_PROCESANDO  = 'procesando';
    public const ESTADO_APROBADO    = 'aprobado';
    public const ESTADO_PAGADO      = 'pagado';
    public const ESTADO_RECHAZADO   = 'rechazado';
    public const ESTADO_CANCELADO   = 'cancelado';


    public const METODO_TARJETA        = 'tarjeta';
    public const METODO_TRANSFERENCIA  = 'transferencia';
    public const METODO_EFECTIVO       = 'efectivo';

    public function pedido()
    {
        return $this->belongsTo(
            Pedido::class,
            'id_pedido',
            'id_pedido'
        );
    }
}