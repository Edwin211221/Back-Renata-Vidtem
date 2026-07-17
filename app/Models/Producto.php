<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';
    protected $primaryKey = 'id_producto';
    public $timestamps = false;

    protected $fillable = [
        'id_categoria',
        'codigo',
        'nombre',
        'descripcion',
        'tipo_producto',
        'precio_base',
        'activo'
    ];

    public const TIPO_VIDRIO     = 'vidrio';
    public const TIPO_ACCESORIO  = 'accesorio';
    public const TIPO_PERFIL     = 'perfil';
    public const TIPO_FERRETERIA = 'ferreteria';

    public function categoria()
{
    return $this->belongsTo(Categoria::class, 'id_categoria');
}

}