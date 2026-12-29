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
use App\Services\Sri\SignatureService;
use App\Services\Sri\SriService;
use App\Services\Xml\XmlRetencionBuilder;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RetencionService
{
    public function __construct(
        protected SriService $sriService,
        protected SignatureService $signatureService,
        protected XmlRetencionBuilder $xmlBuilder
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

            $ultimoSecuencial = Comprobante::where('emisor_id', $emisor->id)
                ->where('establecimiento', $establecimiento)
                ->where('punto_emision', $puntoEmision)
                ->where('tipo_comprobante', '07')
                ->lockForUpdate()
                ->max('secuencial');

            $secuencial = str_pad(((int) $ultimoSecuencial) + 1, 9, '0', STR_PAD_LEFT);
            $fechaEmision = $data['fecha_emision'] ?? now()->toDateString();
            $periodoFiscal = $data['periodo_fiscal'] ?? Carbon::parse($fechaEmision)->format('m/Y');

            $fechaFormateada = Carbon::parse($fechaEmision)->format('dmY');
            $codigoNumerico = str_pad((string) random_int(1, 99999999), 8, '0', STR_PAD_LEFT);

            $claveAcceso = $this->sriService->generarClaveAcceso(
                $fechaFormateada,
                '07',
                $emisor->ruc,
                (string) ($emisor->ambiente ?? '1'),
                $establecimiento,
                $puntoEmision,
                $secuencial,
                $codigoNumerico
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

        $this->procesarSri($comprobante);

        return $comprobante;
    }

    public function procesarSri(Comprobante $comprobante): void
    {
        try {
            $emisor = $comprobante->emisor;

            $p12Relativo = $emisor->p12_path ?? $emisor->firma_p12_path ?? $emisor->firma_path;
            if (! $p12Relativo) {
                throw new Exception('El emisor no tiene configurada la ruta del archivo de firma digital (.p12).');
            }

            $p12Fullpath = match (true) {
                file_exists($p12Relativo) => $p12Relativo,
                file_exists(storage_path('app/' . $p12Relativo)) => storage_path('app/' . $p12Relativo),
                file_exists(storage_path('app/private/' . $p12Relativo)) => storage_path('app/private/' . $p12Relativo),
                default => null,
            };

            if (! $p12Fullpath) {
                throw new Exception("No se encontró el archivo .p12 en storage: {$p12Relativo}");
            }

            $rawPassword = $emisor->p12_password ?? $emisor->clave_p12;
if (empty($rawPassword)) {
    throw new Exception('La contraseña de la firma .p12 está vacía.');
}

try {
    $p12Password = decrypt($rawPassword);
} catch (Throwable) {
    try {
        $p12Password = Crypt::decryptString($rawPassword);
    } catch (Throwable) {
        $p12Password = $rawPassword;
    }
}

            // 1. Generar XML Retención v2.0.0 sin firmar
            $xmlString = $this->xmlBuilder->build($comprobante->load(['emisor', 'cliente', 'retencionDetalles']));
            $relXmlGenerado = "sri/xml_generados/{$comprobante->clave_acceso}.xml";
            Storage::put($relXmlGenerado, $xmlString);

            // 2. Firmar XML XAdES-BES
            $xmlFirmado = $this->signatureService->firmarXml($xmlString, $p12Fullpath, $p12Password);
            $relXmlFirmado = "sri/xml_firmados/{$comprobante->clave_acceso}_firmado.xml";
            Storage::put($relXmlFirmado, $xmlFirmado);

            $comprobante->update([
                'xml_generado_path' => $relXmlGenerado,
                'xml_firmado_path' => $relXmlFirmado,
            ]);

            // 3. Transmitir a Recepción y Autorización SRI
            $ambiente = (string) ($emisor->ambiente ?? '1');
            $resRecepcion = $this->sriService->enviarComprobante($xmlFirmado, $ambiente);

            if (($resRecepcion['estado'] ?? '') === 'RECIBIDA') {
                sleep(2);
                $resAutorizacion = $this->sriService->autorizarComprobante($comprobante->clave_acceso, $ambiente);

                if (in_array($resAutorizacion['estado'] ?? '', ['EN PROCESAMIENTO', 'PPR'], true)) {
                    sleep(3);
                    $resAutorizacion = $this->sriService->autorizarComprobante($comprobante->clave_acceso, $ambiente);
                }

                $comprobante->update([
                    'estado_sri' => $resAutorizacion['estado'] ?? 'PENDIENTE',
                    'fecha_autorizacion' => $resAutorizacion['fechaAutorizacion'] ?? null,
                    'mensajes_sri' => json_encode($resAutorizacion['errores'] ?? []),
                ]);
            } else {
                $comprobante->update([
                    'estado_sri' => 'DEVUELTA',
                    'mensajes_sri' => json_encode($resRecepcion['errores'] ?? []),
                ]);
            }
        } catch (Exception $e) {
            $comprobante->update([
                'estado_sri' => 'ERROR',
                'mensajes_sri' => json_encode([$e->getMessage()]),
            ]);
        }
    }
}