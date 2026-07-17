<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\DetalleCotizacion;
use App\Models\Usuario;

class Cotizacion extends Model
{
    protected $table = 'cotizaciones';

    protected $primaryKey = 'id_cotizacion';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'estado',
        'total'
    ];

    public function detalles()
    {
        return $this->hasMany(
            DetalleCotizacion::class,
            'id_cotizacion',
            'id_cotizacion'
        );
    }

    public function usuario()
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    public function recalcularTotal()
    {
        $total = $this->detalles()->sum('subtotal');

        $this->total = $total;
        $this->save();

        return $this->total;
    }
}