<?php

namespace App\Jobs;

use App\Models\Comprobante;
use App\Services\Sri\SriService;
use App\Services\Sri\XmlAutorizado;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;



class ProcesarComprobanteSriJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 120;
    public array $backoff = [10, 30, 60, 120];

    // Acepta tanto Comprobante como GuiaRemision
    public function __construct(public Model $comprobante) {}

    public function handle(SriService $sriService): void
    {
        $this->comprobante->load('emisor');
        $emisor = $this->comprobante->emisor;
        $ambiente = (string) ($emisor->ambiente ?? '1');

        if ($this->comprobante->estado_sri === 'AUTORIZADO') {
            return;
        }

        if (! $this->comprobante->xml_firmado_path || ! Storage::exists($this->comprobante->xml_firmado_path)) {
            $this->comprobante->update([
                'estado_sri' => 'ERROR',
                'mensajes_sri' => json_encode(['No se encontró el archivo XML firmado en disco.'], JSON_UNESCAPED_UNICODE),
            ]);
            return;
        }

        $xmlFirmado = Storage::get($this->comprobante->xml_firmado_path);

        // 1. Recepción SRI
        $resRecepcion = $sriService->enviarComprobante($xmlFirmado, $ambiente);

        if ($resRecepcion['estado'] === 'ERROR_SOAP') {
            throw new \Exception($resRecepcion['errores'][0] ?? 'Error de conexión SOAP en Recepción SRI.');
        }

                $yaRegistrado = (bool) preg_grep('/^\[(43|70)\]/', $resRecepcion['errores']);

        if ($resRecepcion['estado'] !== 'RECIBIDA' && ! $yaRegistrado) {
            $this->comprobante->update([
                'estado_sri' => 'DEVUELTA',
                'mensajes_sri' => json_encode($resRecepcion['errores'], JSON_UNESCAPED_UNICODE),
            ]);
            return;
        }

        // 2. Autorización SRI
        $resAutorizacion = $sriService->autorizarComprobante($this->comprobante->clave_acceso, $ambiente);

        if ($resAutorizacion['estado'] === 'ERROR_SOAP') {
            throw new \Exception($resAutorizacion['errores'][0] ?? 'Error de conexión SOAP en Autorización SRI.');
        }

        $pendiente = $resAutorizacion['estado'] === 'EN PROCESO'
            || str_starts_with($resAutorizacion['errores'][0] ?? '', 'Sin respuesta');

        if ($pendiente) {
            $this->comprobante->update(['estado_sri' => 'EN PROCESO']);

            if ($this->attempts() < $this->tries) {
                $this->release(60);
            }
            return;
        }
        $this->comprobante->update([
            'estado_sri' => $resAutorizacion['estado'],
            'fecha_autorizacion' => isset($resAutorizacion['fechaAutorizacion'])
                ? Carbon::parse($resAutorizacion['fechaAutorizacion'])
                    ->setTimezone(config('app.timezone'))
                    ->toDateTimeString()
                : null,
            'mensajes_sri' => json_encode($resAutorizacion['errores'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);



        // Guías de remisión aún no tienen RIDE ni envío por correo
        if ($this->comprobante instanceof Comprobante && $resAutorizacion['estado'] === 'AUTORIZADO') {
            $this->comprobante->update([
                'numero_autorizacion' => $resAutorizacion['numeroAutorizacion'] ?? $this->comprobante->clave_acceso,
                'xml_autorizado_path' => XmlAutorizado::guardar($this->comprobante, $resAutorizacion),
            ]);

            EnviarComprobanteSriJob::dispatch($this->comprobante->id);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->comprobante->update([
            'estado_sri' => 'ERROR',
            'mensajes_sri' => json_encode([$exception->getMessage()], JSON_UNESCAPED_UNICODE),
        ]);
    }
}
