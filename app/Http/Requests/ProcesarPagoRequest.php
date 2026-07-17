<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\OrdenPago;

class ProcesarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // luego podemos validar roles
    }

    public function rules(): array
    {
        return [
            'metodo_pago' => [
                'required',
                'string',
                'in:' . implode(',', [
                    OrdenPago::METODO_TARJETA,
                    OrdenPago::METODO_TRANSFERENCIA,
                    OrdenPago::METODO_EFECTIVO
                ])
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'metodo_pago.required' => 'Debe indicar el método de pago.',
            'metodo_pago.in' => 'El método de pago no es válido.'
        ];
    }
}