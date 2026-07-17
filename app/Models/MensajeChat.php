<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MensajeChat extends Model
{
    protected $table = 'mensajes_chat';
    protected $primaryKey = 'id_mensaje';
    public $timestamps = false;

    protected $fillable = [
        'id_sesion',
        'rol',
        'contenido',
        'intencion_detectada',
        'metadatos_json'
    ];

    protected $casts = [
        'metadatos_json' => 'array'
    ];

    public function sesion()
    {
        return $this->belongsTo(SesionChat::class, 'id_sesion', 'id_sesion');
    }
}