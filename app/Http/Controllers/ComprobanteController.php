<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Services\RidePdfService;
use Illuminate\Support\Facades\Storage;

class ComprobanteController extends Controller
{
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