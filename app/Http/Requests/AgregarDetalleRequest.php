<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AgregarDetalleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Por ahora permitimos (luego se conecta con auth)
        return true;
    }

    public function rules(): array
    {
        return [
            'id_producto' => 'required|integer|exists:productos,id_producto',
            'descripcion_tecnica' => 'required|string',
            'cantidad' => 'required|integer|min:1',
            'precio_unitario' => 'required|numeric|min:0.01'
        ];
    }
}