Estimado/a {{ $comprobante->cliente->razon_social ?? 'cliente' }},

Se ha autorizado su comprobante electrónico {{ $comprobante->establecimiento }}-{{ $comprobante->punto_emision }}-{{ $comprobante->secuencial }}.
Clave de acceso: {{ $comprobante->clave_acceso }}
Total: ${{ number_format((float) $comprobante->importe_total, 2, '.', '') }}

Adjunto encontrará el RIDE (PDF) y el XML autorizado.
