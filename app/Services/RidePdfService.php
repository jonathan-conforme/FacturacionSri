<?php

namespace App\Services;

use App\Models\Comprobante;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class RidePdfService
{
    public function generarYGuardar(Comprobante $comprobante, ?string $disk = null, ?string $path = null): string
    {
        $clave = trim((string) $comprobante->clave_acceso);
        if ($clave === '') {
            throw new InvalidArgumentException("El comprobante {$comprobante->id} no tiene clave_acceso.");
        }

        $comprobante->loadMissing(['emisor', 'cliente', 'detalles']);

        $disk = $disk ?? config('filesystems.default', 'local');
        $path = $path ?? "sri/rides/RIDE_{$clave}.pdf";
        $storage = Storage::disk($disk);

        if ($storage->exists($path) && ($storage->size($path) ?? 0) > 0) {
            if ($comprobante->pdf_ride_path !== $path) {
                $comprobante->forceFill(['pdf_ride_path' => $path])->save();
            }

            return $path;
        }

        $pdf = Pdf::loadView('pdf.ride_comprobante', [
            'comprobante' => $comprobante,
            'emisor' => $comprobante->emisor,
            'cliente' => $comprobante->cliente,
            'detalles' => $comprobante->detalles,
        ])->setPaper('a4', 'portrait');

        $output = $pdf->output();
        $storage->put($path, $output);

        $comprobante->forceFill(['pdf_ride_path' => $path])->save();

        return $path;
    }
}