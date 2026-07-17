<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesionChat extends Model
{
    protected $table = 'sesiones_chat';
    protected $primaryKey = 'id_sesion';

    protected $fillable = [
        'id_usuario',
        'id_cotizacion',
        'contexto_json',
        'estado'
    ];

    protected $casts = [
        'contexto_json' => 'array'
    ];

    public function mensajes()
    {
        return $this->hasMany(MensajeChat::class, 'id_sesion', 'id_sesion');
    }
}