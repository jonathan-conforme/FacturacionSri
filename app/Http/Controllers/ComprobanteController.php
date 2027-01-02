<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Services\RidePdfService;
use App\Services\Sri\EmisionElectronica;
use Illuminate\Support\Facades\Storage;

class ComprobanteController extends Controller
{
    public function reintentar(Comprobante $comprobante, EmisionElectronica $emision)
    {
        if (in_array($comprobante->estado_sri, ['AUTORIZADO', 'EN_COLA', 'EN PROCESO'], true)) {
            return back()->with('info', "El comprobante está {$comprobante->estado_sri}; no hace falta reenviarlo.");
        }

        $emision->firmarYEncolar($comprobante);

        return $comprobante->estado_sri === 'ERROR'
            ? back()->with('error', 'No se pudo firmar el comprobante. Revisa el mensaje.')
            : back()->with('info', 'Comprobante enviado nuevamente a la cola del SRI.');
    }

    public function descargarRide(Comprobante $comprobante, RidePdfService $ridePdfService)
    {
        abort_unless($comprobante->estado_sri === 'AUTORIZADO', 404, 'El RIDE solo existe para comprobantes autorizados.');

        $disk = config('filesystems.default', 'local');
        $path = $ridePdfService->generarYGuardar($comprobante, $disk);

        return Storage::disk($disk)->response(
            $path,
            "RIDE_{$comprobante->clave_acceso}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function descargarXml(Comprobante $comprobante)
    {
        $disk = config('filesystems.default', 'local');
        $path = $comprobante->xml_autorizado_path
            ?? $comprobante->xml_firmado_path
            ?? $comprobante->xml_generado_path;

        abort_unless($path && Storage::disk($disk)->exists($path), 404, 'XML no disponible.');

        return Storage::disk($disk)->download(
            $path,
            "{$comprobante->clave_acceso}.xml",
            ['Content-Type' => 'application/xml']
        );
    }
}