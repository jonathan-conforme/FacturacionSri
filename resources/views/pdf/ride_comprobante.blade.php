<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        .box { border: 1px solid #333; padding: 8px; margin-bottom: 8px; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid th, .grid td { border: 1px solid #444; padding: 5px; }
        .grid th { background: #f2f2f2; text-align: left; }
        .num { text-align: right; }
        .clave { font-size: 8px; word-break: break-all; }
    </style>
</head>
<body>
    @php
        $numero = "{$comprobante->establecimiento}-{$comprobante->punto_emision}-{$comprobante->secuencial}";
    @endphp

    <div class="box">
        <strong>{{ $emisor->razon_social ?? 'EMISOR' }}</strong><br>
        RUC: {{ $emisor->ruc ?? '-' }}<br>
        Matriz: {{ $emisor->dir_matriz ?? '-' }}<br>
        Comprobante: {{ $numero }} | Estado SRI: {{ $comprobante->estado_sri }}<br>
        Fecha autorización: {{ $comprobante->fecha_autorizacion ?? 'Pendiente' }}<br>
        <div class="clave">Clave de acceso: {{ $comprobante->clave_acceso }}</div>
    </div>

    <div class="box">
        <strong>Cliente:</strong> {{ $cliente->razon_social ?? '-' }}<br>
        <strong>Identificación:</strong> {{ $cliente->identificacion ?? '-' }}<br>
        <strong>Correo:</strong> {{ $cliente->email ?? '-' }}
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="num">Cant.</th>
                <th class="num">P. Unit.</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detalles as $det)
                <tr>
                    <td>{{ $det->descripcion ?? $det->codigo_principal ?? 'Ítem' }}</td>
                    <td class="num">{{ number_format((float) $det->cantidad, 2) }}</td>
                    <td class="num">{{ number_format((float) $det->precio_unitario, 2) }}</td>
                    <td class="num">{{ number_format((float) $det->precio_total_sin_impuesto, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Sin detalle registrado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <br>

    <table class="grid">
        <tr>
            <th>Subtotal sin impuestos</th>
            <td class="num">${{ number_format((float) $comprobante->total_sin_impuestos, 2) }}</td>
        </tr>
        <tr>
            <th>Subtotal 15%</th>
            <td class="num">${{ number_format((float) $comprobante->subtotal_15, 2) }}</td>
        </tr>
        <tr>
            <th>Subtotal 0%</th>
            <td class="num">${{ number_format((float) $comprobante->subtotal_0, 2) }}</td>
        </tr>
        <tr>
            <th>IVA</th>
            <td class="num">${{ number_format((float) $comprobante->monto_iva, 2) }}</td>
        </tr>
        <tr>
            <th>TOTAL</th>
            <td class="num"><strong>${{ number_format((float) $comprobante->importe_total, 2) }}</strong></td>
        </tr>
    </table>
</body>
</html>
