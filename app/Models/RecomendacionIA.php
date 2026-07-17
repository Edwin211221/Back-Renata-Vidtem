<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecomendacionIA extends Model
{
    protected $table = 'recomendaciones_ia';
    protected $primaryKey = 'id_recomendacion';

    protected $fillable = [
        'id_sesion',
        'tipo',
        'referencia_id',
        'razonamiento_ia',
        'aplicada'
    ];
}