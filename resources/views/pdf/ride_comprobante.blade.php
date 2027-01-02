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
        $titulo = ['01' => 'FACTURA', '04' => 'NOTA DE CRÉDITO', '05' => 'NOTA DE DÉBITO', '07' => 'COMPROBANTE DE RETENCIÓN'][$comprobante->tipo_comprobante] ?? 'COMPROBANTE';
        $porTarifa = $detalles->groupBy(fn ($d) => (string) (float) $d->tarifa);
        $modificado = $comprobante->comprobanteModificado;
        $numero = "{$comprobante->establecimiento}-{$comprobante->punto_emision}-{$comprobante->secuencial}";
    @endphp

    <div class="box">
        <strong>{{ $emisor->razon_social ?? 'EMISOR' }}</strong><br>
        RUC: {{ $emisor->ruc ?? '-' }}<br>
        Matriz: {{ $emisor->dir_matriz ?? '-' }}<br>
        @if(! empty($emisor->dir_establecimiento))
            Establecimiento: {{ $emisor->dir_establecimiento }}<br>
        @endif
        Obligado a llevar contabilidad: {{ $emisor->obligado_contabilidad ?? 'NO' }}<br>
        @if(! empty($emisor->contribuyente_especial))
            Contribuyente especial: {{ $emisor->contribuyente_especial }}<br>
        @endif
        <strong>{{ $titulo }} No. {{ $numero }}</strong> | Estado SRI: {{ $comprobante->estado_sri }}<br>
        Número de autorización: {{ $comprobante->numero_autorizacion ?? $comprobante->clave_acceso }}<br>
        Ambiente: {{ (string) ($emisor->ambiente ?? '1') === '2' ? 'PRODUCCIÓN' : 'PRUEBAS' }} | Emisión: NORMAL<br>
        Fecha de emisión: {{ \Carbon\Carbon::parse($comprobante->fecha_emision)->format('d/m/Y') }}<br>
        @if($modificado)
            Modifica la factura: {{ $modificado->establecimiento }}-{{ $modificado->punto_emision }}-{{ $modificado->secuencial }}<br>
        @endif
        @if($comprobante->motivo)
            Motivo: {{ $comprobante->motivo }}<br>
        @endif
        Fecha autorización: {{ $comprobante->fecha_autorizacion ?? 'Pendiente' }}<br>
        <div class="clave">Clave de acceso: {{ $comprobante->clave_acceso }}</div>
    </div>

    <div class="box">
        <strong>Cliente:</strong> {{ $cliente->razon_social ?? '-' }}<br>
        <strong>Identificación:</strong> {{ $cliente->identificacion ?? '-' }}<br>
        <strong>Correo:</strong> {{ $cliente->email ?? '-' }}
    </div>

    @if($comprobante->tipo_comprobante === '07')
        <table class="grid">
            <tr><th>Documento sustento</th><th>Impuesto</th><th>Código</th><th class="num">Base</th><th class="num">%</th><th class="num">Retenido</th></tr>
            @foreach($comprobante->retencionDetalles as $ret)
                <tr>
                    <td>{{ $ret->num_doc_sustento }}</td>
                    <td>{{ ['1' => 'Renta', '2' => 'IVA', '6' => 'ISD'][$ret->codigo_impuesto] ?? $ret->codigo_impuesto }}</td>
                    <td>{{ $ret->codigo_retencion }}</td>
                    <td class="num">{{ number_format((float) $ret->base_imponible, 2) }}</td>
                    <td class="num">{{ number_format((float) $ret->porcentaje_retener, 2) }}</td>
                    <td class="num">{{ number_format((float) $ret->valor_retenido, 2) }}</td>
                </tr>
            @endforeach
        </table>
        <br>
        <table class="grid">
            <tr><th>TOTAL RETENIDO</th><td class="num"><strong>${{ number_format((float) $comprobante->importe_total, 2) }}</strong></td></tr>
        </table>
    @else
        <table class="grid">
            @if($comprobante->tipo_comprobante === '05')
                <tr><th>Motivo</th><th class="num">Valor</th></tr>
                @foreach($comprobante->motivos as $motivo)
                    <tr><td>{{ $motivo->razon }}</td><td class="num">{{ number_format((float) $motivo->valor, 2) }}</td></tr>
                @endforeach
            @else
                <tr><th>Código</th><th>Descripción</th><th class="num">Cant.</th><th class="num">P. Unit.</th><th class="num">Desc.</th><th class="num">Subtotal</th></tr>
                @foreach($detalles as $det)
                    <tr>
                        <td>{{ $det->codigo_principal }}</td>
                        <td>{{ $det->descripcion }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $det->cantidad, 6), '0'), '.') }}</td>
                        <td class="num">{{ number_format((float) $det->precio_unitario, 2) }}</td>
                        <td class="num">{{ number_format((float) $det->descuento, 2) }}</td>
                        <td class="num">{{ number_format((float) $det->precio_total_sin_impuesto, 2) }}</td>
                    </tr>
                @endforeach
            @endif
        </table>
        <br>
        <table class="grid">
            <tr><th>Subtotal sin impuestos</th><td class="num">${{ number_format((float) $comprobante->total_sin_impuestos, 2) }}</td></tr>
            @if($comprobante->tipo_comprobante === '05')
                <tr><th>IVA {{ (float) ($comprobante->tarifa_iva ?? 15) }}%</th><td class="num">${{ number_format((float) $comprobante->monto_iva, 2) }}</td></tr>
            @else
                <tr><th>Total descuento</th><td class="num">${{ number_format((float) $detalles->sum('descuento'), 2) }}</td></tr>
                @foreach($porTarifa as $tarifa => $grupo)
                    <tr><th>Subtotal {{ (float) $tarifa }}%</th><td class="num">${{ number_format((float) $grupo->sum('base_imponible'), 2) }}</td></tr>
                    <tr><th>IVA {{ (float) $tarifa }}%</th><td class="num">${{ number_format((float) $grupo->sum('valor_impuesto'), 2) }}</td></tr>
                @endforeach
            @endif
            @if((float) $comprobante->propina > 0)
                <tr><th>Propina</th><td class="num">${{ number_format((float) $comprobante->propina, 2) }}</td></tr>
            @endif
            <tr><th>TOTAL</th><td class="num"><strong>${{ number_format((float) $comprobante->importe_total, 2) }}</strong></td></tr>
        </table>
    @endif
</body>
</html>
