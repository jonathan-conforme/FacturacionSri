<?php

namespace App\Jobs;

use App\Mail\ComprobanteSriMail;
use App\Models\Comprobante;
use App\Services\RidePdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class EnviarComprobanteSriJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;
    public array $backoff = [60, 300, 1800];

    public function __construct(public int $comprobanteId) {}

    public function handle(RidePdfService $ridePdfService): void
    {
        $comprobante = Comprobante::with(['cliente', 'emisor'])->findOrFail($this->comprobanteId);

        if ($comprobante->estado_sri !== 'AUTORIZADO') {
            return;
        }

        $email = $comprobante->cliente?->email;
        if (! $email) {
            return;
        }

        $disk = config('filesystems.default', 'local');
        $clave = $comprobante->clave_acceso;

        $xmlPath = $comprobante->xml_autorizado_path
            ?? $comprobante->xml_firmado_path
            ?? "sri/xml_autorizados/{$clave}.xml";

        $pdfPath = $comprobante->pdf_ride_path
            ?? "sri/rides/RIDE_{$clave}.pdf";

        if (! Storage::disk($disk)->exists($xmlPath)) {
            throw new \RuntimeException("No se encontró el XML del comprobante en {$disk}:{$xmlPath}");
        }

        if (! Storage::disk($disk)->exists($pdfPath)) {
            $pdfPath = $ridePdfService->generarYGuardar($comprobante, $disk, $pdfPath);
        }

        $mail = Mail::to($email);
        if (! empty($comprobante->cliente?->email_cc)) {
            $mail->cc($comprobante->cliente->email_cc);
        }

        $mail->send(new ComprobanteSriMail($comprobante, $disk, $pdfPath, $xmlPath));

        $comprobante->forceFill([
            'correo_enviado_at' => now(),
            'correo_estado' => 'ENVIADO',
            'correo_error' => null,
        ])->save();
    }

    public function failed(\Throwable $e): void
    {
        Comprobante::whereKey($this->comprobanteId)->update([
            'correo_estado' => 'FALLIDO',
            'correo_error' => mb_substr($e->getMessage(), 0, 1000),
        ]);
    }
}

