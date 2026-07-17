<?php

namespace App\Services;

use App\Models\Auditoria;
use Illuminate\Support\Facades\Auth;

class AuditoriaService
{
    public function registrar(
        string $tabla,
        int $idRegistro,
        string $accion,
        ?array $antes = null,
        ?array $despues = null,
        ?int $idUsuario = null
    ): void {

        Auditoria::create([
            'tabla_afectada'   => $tabla,
            'id_registro'      => $idRegistro,
            'accion'           => $accion,
            'datos_anteriores' => $antes,
            'datos_nuevos'     => $despues,
            'id_usuario'       => $idUsuario ?? Auth::id(),
            'fecha'            => now()
        ]);
    }
}