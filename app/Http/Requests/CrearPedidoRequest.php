<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrearPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_cotizacion'     => 'required|exists:cotizaciones,id_cotizacion',
            'id_sucursal'       => 'required|exists:sucursales,id_sucursal',
            'tipo_envio'        => 'required|string|max:50',
            'ciudad_destino'    => 'nullable|string|max:100',
            'direccion_entrega' => 'nullable|string|max:255'
        ];
    }

    public function messages(): array
    {
        return [
            'id_cotizacion.required' => 'Debe indicar la cotización.',
            'id_cotizacion.exists'   => 'La cotización no existe.',

            'id_sucursal.required'   => 'Debe indicar la sucursal.',
            'id_sucursal.exists'     => 'La sucursal no existe.',

            'tipo_envio.required'    => 'Debe indicar el tipo de envío.'
        ];
    }
}