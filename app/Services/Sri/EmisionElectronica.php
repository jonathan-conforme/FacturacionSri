<?php

namespace App\Services\Sri;

use App\Jobs\ProcesarComprobanteSriJob;
use App\Models\Comprobante;
use App\Models\GuiaRemision;
use App\Services\Xml\XmlFacturaBuilder;
use App\Services\Xml\XmlGuiaRemisionBuilder;
use App\Services\Xml\XmlNotaCreditoBuilder;
use App\Services\Xml\XmlNotaDebitoBuilder;
use App\Services\Xml\XmlRetencionBuilder;
use Exception;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Único camino para generar el XML, firmarlo y encolar el envío al SRI.
 * Sirve tanto para emitir como para reintentar (misma clave y secuencial).
 */
class EmisionElectronica
{
    private const CONSTRUCTORES = [
        '01' => XmlFacturaBuilder::class,
        '04' => XmlNotaCreditoBuilder::class,
        '05' => XmlNotaDebitoBuilder::class,
        '07' => XmlRetencionBuilder::class,
    ];

    public function __construct(private SignatureService $firma) {}

    public function firmarYEncolar(Comprobante|GuiaRemision $documento): void
    {
        $password = null;

        try {
            $emisor = $documento->emisor;

            if (! $emisor->p12_path || ! Storage::exists($emisor->p12_path)) {
                throw new Exception('El emisor no tiene un certificado .p12 disponible.');
            }

            $password = $emisor->clave_p12;

            if ($password === '') {
                throw new Exception('La contraseña de la firma .p12 está vacía.');
            }

            $xml = app($this->constructorPara($documento))->generarXml($documento);
            $rutaXml = "sri/xml_generados/{$documento->clave_acceso}.xml";
            Storage::put($rutaXml, $xml);

            $rutaFirmado = "sri/xml_firmados/{$documento->clave_acceso}_firmado.xml";
            Storage::put($rutaFirmado, $this->firma->firmarXml($xml, Storage::path($emisor->p12_path), $password));

            $documento->update([
                'xml_generado_path' => $rutaXml,
                'xml_firmado_path' => $rutaFirmado,
                'estado_sri' => 'EN_COLA',
                'mensajes_sri' => null,
            ]);

            ProcesarComprobanteSriJob::dispatch($documento);
        } catch (Throwable $e) {
            $mensaje = $password ? str_replace($password, '********', $e->getMessage()) : $e->getMessage();

            $documento->update([
                'estado_sri' => 'ERROR',
                'mensajes_sri' => json_encode([$mensaje], JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    private function constructorPara(Comprobante|GuiaRemision $documento): string
    {
        if ($documento instanceof GuiaRemision) {
            return XmlGuiaRemisionBuilder::class;
        }

        return self::CONSTRUCTORES[$documento->tipo_comprobante]
            ?? throw new Exception("Tipo de comprobante {$documento->tipo_comprobante} no soportado.");
    }
}
