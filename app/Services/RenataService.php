<?php

namespace App\Services;

use App\Models\SesionChat;
use App\Models\MensajeChat;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Pedido;
use App\Models\OrdenPago;

class RenataService
{
    protected CotizacionService $cotizacionService;
    protected PedidoService $pedidoService;
    protected PagoService $pagoService;
    protected OpenAIService $openAIService;

    public function __construct(
        CotizacionService $cotizacionService,
        PedidoService $pedidoService,
        PagoService $pagoService,
        OpenAIService $openAIService
    ) {
        $this->cotizacionService = $cotizacionService;
        $this->pedidoService     = $pedidoService;
        $this->pagoService       = $pagoService;
        $this->openAIService     = $openAIService;
    }

    public function procesarMensaje(
        string $mensaje,
        ?int $idUsuario = null,
        ?int $idSesion = null
    ) {

        $sesion = $this->obtenerSesion($idUsuario, $idSesion);

        MensajeChat::create([
            'id_sesion' => $sesion->id_sesion,
            'rol'       => 'usuario',
            'contenido' => $mensaje
        ]);

        try {
            $intencion = $this->openAIService->detectarIntencion($mensaje);
        } catch (\Exception $e) {
            $intencion = $this->detectarIntencion($mensaje);
        }

        $resultadoBackend = $this->manejarIntencion(
            $mensaje,
            $intencion,
            $sesion
        );

        if (is_array($resultadoBackend)) {
            return array_merge([
                'session_id' => $sesion->id_sesion
            ], $resultadoBackend);
        }

        // --- MEMORIA BASE DE DATOS ---
        $historialDB = MensajeChat::where('id_sesion', $sesion->id_sesion)
            ->orderBy('id_mensaje', 'asc')
            ->take(15)
            ->get();

        $historial = $historialDB->map(function($msg) {
            return [
                'role'    => $msg->rol === 'renata' ? 'assistant' : 'user',
                'content' => $msg->contenido
            ];
        })->toArray();

        try {
            $respuesta = $this->openAIService->generarRespuestaNatural(
                $mensaje,
                $intencion,
                $resultadoBackend,
                $historial // <-- AQUÍ LE INYECTAMOS LA MEMORIA A RENATA
            );
        } catch (\Exception $e) {
            $respuesta = $resultadoBackend;
        }

        MensajeChat::create([
            'id_sesion'           => $sesion->id_sesion,
            'rol'                 => 'renata',
            'contenido'           => $respuesta,
            'intencion_detectada' => $intencion
        ]);

        return [
            'session_id' => $sesion->id_sesion,
            'respuesta'  => $respuesta
        ];
    }

    private function obtenerSesion(?int $idUsuario, ?int $idSesion): SesionChat
    {
        if ($idSesion) {
            $sesion = SesionChat::where('id_sesion', $idSesion)->first();

            if (!$sesion) {
                throw new \Exception('Sesión no encontrada.');
            }

            if ($idUsuario && !$sesion->id_usuario) {
                $sesion->id_usuario = $idUsuario;
                $sesion->save();
            }

            return $sesion;
        }

        return SesionChat::create([
            'id_usuario'    => $idUsuario,
            'estado'        => 'activa',
            'contexto_json' => ['carrito' => []]
        ]);
    }

    private function manejarIntencion(
        string $mensaje,
        string $intencion,
        SesionChat $sesion
    ): array|string
    {
        return match ($intencion) {
            'saludo' => "¡Hola! Soy Renata, tu asistente en VIDTEM. ¿En qué te puedo ayudar hoy? ¿Buscas algún vidrio en específico?",
            
            'consultar_disponibilidad' => $this->verificarDisponibilidad($mensaje),
            
            'confirmar_cotizacion' => $this->confirmarCotizacion($sesion),
            'pagar' => $this->mostrarOpcionesPago($sesion),
            'pago_transferencia' => $this->procesarPagoSesion($sesion, OrdenPago::METODO_TRANSFERENCIA),
            'pago_tarjeta' => $this->procesarPagoSesion($sesion, OrdenPago::METODO_TARJETA),
            'asesoria_producto' => $this->asesorarProducto($mensaje),
            'solicitar_factura' => $this->enviarFactura($sesion),
            'recomendacion' => $this->asesorarProducto($mensaje),

            default => $this->agregarProductoAlCarrito($mensaje, $sesion),
        };
    }

    private function confirmarCotizacion(SesionChat $sesion): string
    {
        if (!$sesion->id_usuario) {
            return "Para confirmar la cotización debes iniciar sesión.";
        }

        $contexto = $this->obtenerContextoSeguro($sesion);

        if (empty($contexto['carrito'])) {
            return "Tu carrito está vacío.";
        }

        $usuario = Usuario::findOrFail($sesion->id_usuario);
        $cotizacion = $this->cotizacionService->crear($usuario);

        foreach ($contexto['carrito'] as $item) {
            $this->cotizacionService->agregarDetalle(
                $usuario,
                $cotizacion->id_cotizacion,
                $item
            );
        }

        $this->cotizacionService->confirmar($cotizacion->id_cotizacion);

        $pedido = $this->pedidoService->crearDesdeCotizacion(
            $usuario->id_usuario,
            $cotizacion->id_cotizacion,
            1,
            'retiro'
        );

        $sesion->contexto_json = ['carrito' => []];
        $sesion->save();

        return "Pedido #{$pedido->id_pedido} creado correctamente.";
    }

    private function mostrarOpcionesPago(SesionChat $sesion): array|string
    {
        if (!$sesion->id_usuario) {
            return "Debes iniciar sesión para pagar.";
        }

        // --- Auto-confirmar carrito si el cliente se saltó el paso ---
        $contexto = $this->obtenerContextoSeguro($sesion);
        if (!empty($contexto['carrito'])) {
            $this->confirmarCotizacion($sesion);
        }

        // --- Buscar el último pedido pendiente generado ---
        $pedido = Pedido::where('estado', Pedido::ESTADO_PENDIENTE_PAGO)
            ->whereHas('cotizacion', function ($query) use ($sesion) {
                $query->where('id_usuario', $sesion->id_usuario);
            })
            ->orderBy('id_pedido', 'desc')
            ->first();

        if (!$pedido) {
            return "No tienes pedidos pendientes.";
        }

        return [
            'mensaje' => "Tu pedido #{$pedido->id_pedido} está pendiente de pago. ¿Deseas pagar con tarjeta o transferencia?",
            'id_pedido' => $pedido->id_pedido
        ];
    }

    private function procesarPagoSesion(SesionChat $sesion, string $metodo): array|string
    {
        if (!$sesion->id_usuario) {
            return "Debes iniciar sesión para procesar el pago.";
        }

        $pedido = Pedido::where('estado', Pedido::ESTADO_PENDIENTE_PAGO)
            ->whereHas('cotizacion', function ($query) use ($sesion) {
                $query->where('id_usuario', $sesion->id_usuario);
            })
            ->orderBy('id_pedido', 'desc')
            ->first();

        if (!$pedido) {
            return "No tienes pedidos pendientes.";
        }

        if ($metodo === OrdenPago::METODO_TARJETA) {
            return [
                'mensaje' => null,
                'redirect_to_pago' => true,
                'id_pedido' => $pedido->id_pedido
            ];
        }

        if ($metodo === OrdenPago::METODO_TRANSFERENCIA) {
            $this->pagoService->procesar(
                $sesion->id_usuario,
                $pedido->id_pedido,
                $metodo
            );

            return "Pago registrado correctamente y está en revisión.";
        }

        return "Método de pago no válido.";
    }

    private function enviarFactura(SesionChat $sesion): string
    {
        if (!$sesion->id_usuario) {
            return "Debes iniciar sesión para consultar tu factura.";
        }

        // --- Obtener la factura más reciente generada ---
        $pedido = Pedido::where('estado', Pedido::ESTADO_PAGADO)
            ->whereHas('cotizacion', function ($query) use ($sesion) {
                $query->where('id_usuario', $sesion->id_usuario);
            })
            ->with('factura')
            ->get()
            ->sortByDesc(function($p) {
                return $p->factura->id_factura ?? 0;
            })
            ->first();

        if (!$pedido || !$pedido->factura) {
            return "No encontré una factura disponible.";
        }

        $url = url("/api/facturas/{$pedido->factura->id_factura}/descargar");

        return "¡Claro! 😊 Aquí tienes tu factura del pedido #{$pedido->id_pedido}:\n\n<a href=\"{$url}\" target=\"_blank\" style=\"color: #0f9ea8; font-weight: bold; text-decoration: underline;\">Descargar Factura</a>";
    }

    private function asesorarProducto(string $mensaje): string
    {
        $mensaje = strtolower($mensaje);

        // BAÑO
        if (str_contains($mensaje, 'baño')) {
            return "Recomendación técnica: vidrio templado esmerilado de 8mm. 
            Es ideal para ventanas de baño porque brinda privacidad y resiste muy bien la humedad.";
        }

        // GARAGE
        if (str_contains($mensaje, 'garage') || str_contains($mensaje, 'garaje')) {
            return "Recomendación técnica: vidrio templado de 10mm. 
            Ofrece mayor resistencia ante impactos y cambios térmicos, ideal para espacios como garajes.";
        }

        // EXTERIOR
        if (str_contains($mensaje, 'exterior')) {
            return "Recomendación técnica: vidrio templado de 10mm. 
            Proporciona mayor seguridad y resistencia ante condiciones climáticas.";
        }

        // INTERIOR
        if (str_contains($mensaje, 'interior')) {
            return "Recomendación técnica: vidrio templado de 8mm. 
            Es una opción equilibrada en resistencia y estética para espacios interiores.";
        }

        // VENTANA GENERAL
        if (str_contains($mensaje, 'ventana')) {
            return "Recomendación técnica: vidrio templado de 8mm. 
            Es una opción estándar segura y resistente para ventanas residenciales.";
        }

        // PUERTA
        if (str_contains($mensaje, 'puerta')) {
            return "Recomendación técnica: vidrio templado de 10mm. 
            Proporciona mayor rigidez y seguridad para estructuras móviles como puertas.";
        }

        // DEFAULT
        return "Recomendación técnica: vidrio templado de 8mm. 
        Es una opción versátil y segura para la mayoría de aplicaciones residenciales.";
    }

    private function agregarProductoAlCarrito(string $mensaje, SesionChat $sesion): string
    {
        $cantidad = $this->extraerCantidad($mensaje);
        $producto = $this->buscarProductoPorMensaje($mensaje);

        if (!$producto) {
            return "No pude identificar el producto. ¿Podrías especificar tipo o espesor?";
        }

        $contexto = $this->obtenerContextoSeguro($sesion);

        $contexto['carrito'][] = [
            'id_producto'         => $producto->id_producto,
            'descripcion_tecnica' => $producto->nombre,
            'cantidad'            => $cantidad,
            'precio_unitario'     => $producto->precio_base
        ];

        $sesion->contexto_json = $contexto;
        $sesion->save();

        return "{$cantidad} unidad(es) de {$producto->nombre} agregadas al carrito.";
    }

    private function verificarDisponibilidad(string $mensaje): string
    {
        $producto = $this->buscarProductoPorMensaje($mensaje);

        if ($producto) {
            return "Sí, tenemos disponible el producto: {$producto->nombre}. ¿Te gustaría que lo agregue a tu carrito o necesitas alguna recomendación técnica sobre él?";
        }

        return "Actualmente no encontré ese producto específico en nuestro catálogo. Sin embargo, tenemos excelentes opciones en vidrio templado. ¿Te gustaría que te asesore con alguna alternativa?";
    }

    private function obtenerContextoSeguro(SesionChat $sesion): array
    {
        return is_array($sesion->contexto_json)
            ? $sesion->contexto_json
            : ['carrito' => []];
    }

    private function extraerCantidad(string $mensaje): int
    {
        $mensajeLimpio = preg_replace('/(\d+)\s*mm/i', '', $mensaje);
        
        if (preg_match('/\b(\d+)\b/', $mensajeLimpio, $matches)) {
            return (int) $matches[1];
        }
        return 1;
    }

    private function buscarProductoPorMensaje(string $mensaje)
    {
        $mensajeLimpio = strtolower(str_replace([' de ', ' para ', ' '], ['', '', ''], $mensaje));
        $productos = Producto::where('activo', 1)->get();

        $productosOrdenados = $productos->sortByDesc(function ($producto) {
            return strlen($producto->nombre);
        });

        foreach ($productosOrdenados as $producto) {
            $nombreLimpio = strtolower(str_replace(' ', '', $producto->nombre));
            
            if (str_contains($mensajeLimpio, $nombreLimpio)) {
                return $producto;
            }
        }

        return Producto::where('activo', 1)
            ->where('nombre', 'LIKE', "%{$mensaje}%")
            ->first();
    }

    private function detectarIntencion(string $mensaje): string
    {
        $mensaje = strtolower($mensaje);

        if (str_contains($mensaje, 'hola') || str_contains($mensaje, 'buenos días') || str_contains($mensaje, 'saludos')) return 'saludo';
        
        if (str_contains($mensaje, 'dispone') || str_contains($mensaje, 'tienen') || str_contains($mensaje, 'tienes') || str_contains($mensaje, 'hay')) return 'consultar_disponibilidad';

        if (str_contains($mensaje, 'confirmo')) return 'confirmar_cotizacion';
        if (str_contains($mensaje, 'pagar')) return 'pagar';
        if (str_contains($mensaje, 'transferencia')) return 'pago_transferencia';
        if (str_contains($mensaje, 'tarjeta')) return 'pago_tarjeta';
        if (str_contains($mensaje, 'factura')) return 'solicitar_factura';

        if (
            str_contains($mensaje, 'qué tipos') ||
            str_contains($mensaje, 'opciones') ||
            str_contains($mensaje, 'diferencia') ||
            str_contains($mensaje, 'recomiendas')
        ) {
            return 'asesoria_producto';
        }

        return 'agregar_producto';
    }
}