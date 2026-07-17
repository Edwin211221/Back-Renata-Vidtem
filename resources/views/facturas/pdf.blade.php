<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->numero_factura }}</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111;
        }

        .membrete {
            text-align: center;
            margin-bottom: 15px;
        }

        .membrete img {
            width: 180px;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
        }

        .info {
            margin-top: 10px;
            margin-bottom: 15px;
        }

        .info p {
            margin: 4px 0;
        }

        hr {
            margin: 15px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background: #111827;
            color: #ffffff;
            padding: 8px;
            font-weight: bold;
            text-align: center;
        }

        td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: center;
        }

        .total-container {
            margin-top: 20px;
            text-align: right;
        }

        .total {
            font-size: 14px;
            font-weight: bold;
        }

        .extra-info {
            margin-top: 20px;
            font-size: 11px;
        }

        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>

<body>

<div class="membrete">
    <img src="{{ public_path('images/renata-membrete.png') }}" alt="Renata Membrete">
</div>

<div class="header">
    <h2>VIDTEM Cía. Ltda.</h2>
    <p>Factura Electrónica</p>
</div>

<div class="info">
    <p><strong>Número:</strong> {{ $factura->numero_factura }}</p>
    <p><strong>Fecha:</strong>
        {{ $factura->fecha_emision 
            ? $factura->fecha_emision->format('d/m/Y H:i')
            : '-' 
        }}
    </p>
</div>

<hr>

<h3>Detalle de Productos</h3>

<table>
    <thead>
        <tr>
            <th>Producto</th>
            <th>Cantidad</th>
            <th>Precio Unitario</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @foreach($cotizacion->detalles as $detalle)
        <tr>
            <td>{{ $detalle->descripcion_tecnica }}</td>
            <td>{{ $detalle->cantidad }}</td>
            <td>${{ number_format($detalle->precio_unitario, 2) }}</td>
            <td>${{ number_format($detalle->subtotal, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="total-container">
    <div class="total">
        Total: ${{ number_format($factura->total, 2) }}
    </div>
</div>

<div class="extra-info">
    <p><strong>Método de Pago:</strong> Tarjeta</p>
    <p><strong>Generado por:</strong> Edwin Barrazueta</p>
</div>

<div class="footer">
    Documento generado automáticamente por el sistema RENATA.<br>
    Gracias por confiar en VIDTEM.
</div>

</body>
</html>