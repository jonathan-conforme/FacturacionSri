<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\ConceptoRetencion;
use App\Models\Emisor;
use App\Models\FormaPago;
use App\Models\ImpuestoTarifa;
use App\Models\SustentoTributario;
use App\Models\TipoComprobante;
use App\Services\Sri\EmisionElectronica;
use App\Services\Sri\NumeracionSri;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RetencionService
{
    public function __construct(
        protected NumeracionSri $numeracion,
        protected EmisionElectronica $emision
    ) {}

    public function listarPaginado(int $porPagina = 10): LengthAwarePaginator
    {
        return Comprobante::with(['cliente', 'emisor'])
            ->where('tipo_comprobante', '07')
            ->latest()
            ->paginate($porPagina);
    }

    public function obtenerDatosFormulario(?int $facturaId = null): array
    {
        return [
            'proveedores' => Cliente::orderBy('razon_social')->get(),
            'emisores' => Emisor::all(),
            'catalogos' => $this->obtenerCatalogosTributarios(),
            'facturaSustento' => $facturaId ? $this->obtenerFacturaSustento($facturaId) : null,
        ];
    }

    public function obtenerCatalogosTributarios(): array
    {
        return [
            'sustentos' => SustentoTributario::activos()->get(),
            'tiposDocumento' => TipoComprobante::where('activo', true)
                ->whereNotIn('codigo', ['04', '06', '07'])
                ->orderBy('codigo')
                ->get(),
            'tarifasIva' => ImpuestoTarifa::where('activo', true)
                ->where('codigo_impuesto', '2')
                ->orderByDesc('porcentaje')
                ->get(),
            'formasPago' => FormaPago::activos()->get(),
            'conceptosRetencion' => ConceptoRetencion::activos()
                ->get()
                ->groupBy('codigo_impuesto'),
        ];
    }

    public function obtenerFacturaSustento(int $facturaId): ?array
    {
        $factura = Comprobante::with('cliente')->find($facturaId);

        if (! $factura) {
            return null;
        }

        return [
            'cliente_id' => $factura->cliente_id,
            'cod_doc' => $factura->tipo_comprobante,
            'establecimiento' => $factura->establecimiento,
            'punto_emision' => $factura->punto_emision,
            'secuencial' => $factura->secuencial,
            'fecha_emision' => optional($factura->fecha_emision)->format('Y-m-d') ?? $factura->fecha_emision,
            'clave_acceso' => $factura->clave_acceso,
            'subtotal_sin_impuestos' => $factura->total_sin_impuestos,
            'valor_iva' => $factura->monto_iva,
            'importe_total' => $factura->importe_total,
        ];
    }

    public function construirMensajeResultado(Comprobante $comprobante): array
    {
        if ($comprobante->estado_sri === 'AUTORIZADO') {
            return [
                'type' => 'success',
                'text' => "Retención {$comprobante->establecimiento}-{$comprobante->punto_emision}-{$comprobante->secuencial} AUTORIZADA por el SRI.",
            ];
        }

        $errores = json_decode((string) $comprobante->mensajes_sri, true) ?? [];
        $detalleError = 'Revisar log de mensajes SRI.';

        if (is_array($errores) && count($errores) > 0) {
            $detalleError = is_array($errores[0])
                ? ($errores[0]['mensaje'] ?? json_encode($errores[0]))
                : (string) $errores[0];
        }

        return [
            'type' => 'warning',
            'text' => "Estado SRI: {$comprobante->estado_sri}. {$detalleError}",
        ];
    }

    public function crear(array $data): Comprobante
    {
        $comprobante = DB::transaction(function () use ($data) {
            $emisor = Emisor::findOrFail($data['emisor_id']);

            $establecimiento = $emisor->codigo_establecimiento
                ?? $emisor->establecimiento
                ?? $data['establecimiento']
                ?? '001';

            $puntoEmision = $emisor->punto_emision
                ?? $data['punto_emision']
                ?? '001';

            $fechaEmision = $data['fecha_emision'] ?? now()->toDateString();
            $periodoFiscal = $data['periodo_fiscal'] ?? Carbon::parse($fechaEmision)->format('m/Y');

            $secuencial = $this->numeracion->siguienteSecuencial(
                Comprobante::where('emisor_id', $emisor->id)
                    ->where('tipo_comprobante', '07')
                    ->where('establecimiento', $establecimiento)
                    ->where('punto_emision', $puntoEmision)
            );

            $claveAcceso = $this->numeracion->claveAcceso(
                $emisor, '07', $fechaEmision, $establecimiento, $puntoEmision, $secuencial
            );

            $totalBaseImponible = 0.0;
            $totalRetenido = 0.0;

            foreach ($data['docs_sustento'] as $doc) {
                foreach ($doc['retenciones'] as $ret) {
                    $base = (float) $ret['base_imponible'];
                    $valorRet = round($base * ((float) $ret['porcentaje_retener'] / 100), 2);
                    $totalBaseImponible += $base;
                    $totalRetenido += $valorRet;
                }
            }

            $esAutorretencion = (bool) ($data['es_autorretencion'] ?? false);

            $comprobante = Comprobante::create([
                'emisor_id' => $emisor->id,
                'cliente_id' => $esAutorretencion ? null : ($data['cliente_id'] ?? null),
                'tipo_comprobante' => '07',
                'establecimiento' => $establecimiento,
                'punto_emision' => $puntoEmision,
                'secuencial' => $secuencial,
                'clave_acceso' => $claveAcceso,
                'fecha_emision' => $fechaEmision,
                'periodo_fiscal' => $periodoFiscal,
                'total_sin_impuestos' => round($totalBaseImponible, 2),
                'subtotal_15' => 0.00,
                'subtotal_0' => 0.00,
                'monto_iva' => 0.00,
                'importe_total' => round($totalRetenido, 2),
                'estado_sri' => 'PENDIENTE',
                'metadata_ats' => [
                    'version_xml' => '2.0.0',
                    'es_autorretencion' => $esAutorretencion,
                    'parte_rel' => $data['parte_rel'] ?? 'NO',
                    'tipo_sujeto_retenido' => $data['tipo_sujeto_retenido'] ?? '02',
                    'docs_sustento' => $data['docs_sustento'],
                    'info_adicional' => $data['info_adicional'] ?? [],
                ],
            ]);

            foreach ($data['docs_sustento'] as $doc) {
                $numDocLimpio = preg_replace('/\D/', '', $doc['num_doc_sustento']);

                foreach ($doc['retenciones'] as $ret) {
                    $valorRet = round(((float) $ret['base_imponible'] * (float) $ret['porcentaje_retener']) / 100, 2);

                    $comprobante->retencionDetalles()->create([
                        'cod_sustento' => $doc['cod_sustento'] ?? '01',
                        'cod_doc_sustento' => $doc['cod_doc_sustento'] ?? '01',
                        'num_doc_sustento' => str_pad($numDocLimpio, 15, '0', STR_PAD_LEFT),
                        'fecha_emision_doc_sustento' => $doc['fecha_emision_doc_sustento'],
                        'num_aut_doc_sustento' => $doc['num_aut_doc_sustento'] ?? null,
                        'pago_loc_ext' => $doc['pago_loc_ext'] ?? '01',
                        'total_sin_impuestos_sustento' => $doc['total_sin_impuestos'],
                        'codigo_porcentaje_iva_sustento' => $doc['codigo_porcentaje_iva'],
                        'tarifa_iva_sustento' => $doc['tarifa_iva'],
                        'valor_iva_sustento' => $doc['valor_iva_sustento'],
                        'importe_total_sustento' => $doc['importe_total'],
                        'forma_pago_sustento' => $doc['forma_pago'] ?? '20',
                        'codigo_impuesto' => $ret['codigo_impuesto'],
                        'codigo_retencion' => $ret['codigo_retencion'],
                        'base_imponible' => $ret['base_imponible'],
                        'porcentaje_retener' => $ret['porcentaje_retener'],
                        'valor_retenido' => $valorRet,
                    ]);
                }
            }

            return $comprobante;
        });

        $this->emision->firmarYEncolar($comprobante);

        return $comprobante;
    }
}
