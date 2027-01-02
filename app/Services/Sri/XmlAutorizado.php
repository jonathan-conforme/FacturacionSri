<?php

namespace App\Services\Sri;

use App\Models\Comprobante;
use DOMDocument;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda el XML de autorización: datos del SRI + comprobante firmado en CDATA.
 */
class XmlAutorizado
{
    public static function guardar(Comprobante $comprobante, array $autorizacion): string
    {
        $contenido = $autorizacion['comprobante']
            ?? Storage::get($comprobante->xml_firmado_path);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $raiz = $dom->appendChild($dom->createElement('autorizacion'));

        $campos = [
            'estado' => 'AUTORIZADO',
            'numeroAutorizacion' => $autorizacion['numeroAutorizacion'] ?? $comprobante->clave_acceso,
            'fechaAutorizacion' => $autorizacion['fechaAutorizacion'] ?? '',
            'ambiente' => (string) $comprobante->emisor->ambiente === '2' ? 'PRODUCCIÓN' : 'PRUEBAS',
        ];

        foreach ($campos as $etiqueta => $valor) {
            $raiz->appendChild($dom->createElement($etiqueta))->appendChild($dom->createTextNode((string) $valor));
        }

        $raiz->appendChild($dom->createElement('comprobante'))->appendChild($dom->createCDATASection($contenido));

        $ruta = "sri/xml_autorizados/{$comprobante->clave_acceso}.xml";
        Storage::put($ruta, $dom->saveXML());

        return $ruta;
    }
}
