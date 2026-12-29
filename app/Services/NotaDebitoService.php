<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\Emisor;
use App\Models\ImpuestoTarifa;
use App\Services\Sri\SignatureService;
use App\Services\Sri\SriService;
use App\Services\Xml\XmlNotaDebitoBuilder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcesarComprobanteSriJob;

class NotaDebitoService
{
    public function __construct(
        protected SriService $sriService,
        protected SignatureService $signatureService,
        protected XmlNotaDebitoBuilder $xmlBuilder
    ) {}

    public function crear(array $data): Comprobante
    {
        $comprobante = DB::transaction(function () use ($data) {
            $emisor = Emisor::findOrFail($data['emisor_id']);
            $facturaOrigen = Comprobante::find($data['comprobante_id'] ?? null);

            $establecimiento = $emisor->codigo_establecimiento ?? $emisor->establecimiento ?? $facturaOrigen?->establecimiento ?? '001';
            $puntoEmision = $emisor->punto_emision ?? $facturaOrigen?->punto_emision ?? '001';

            $ultimoSecuencial = Comprobante::where('emisor_id', $emisor->id)
                ->where('establecimiento', $establecimiento)
                ->where('punto_emision', $puntoEmision)
                ->where('tipo_comprobante', '05')
                ->lockForUpdate()
                ->max('secuencial');

            $secuencial = str_pad(((int) $ultimoSecuencial) + 1, 9, '0', STR_PAD_LEFT);
            $fechaEmision = $data['fecha_emision'] ?? now()->toDateString();

            $fechaFormateada = Carbon::parse($fechaEmision)->format('dmY');
            $codigoNumerico = str_pad((string) random_int(1, 99999999), 8, '0', STR_PAD_LEFT);

            $claveAcceso = $this->sriService->generarClaveAcceso(
                $fechaFormateada,
                '05',
                $emisor->ruc,
                (string) ($emisor->ambiente ?? '1'),
                $establecimiento,
                $puntoEmision,
                $secuencial,
                $codigoNumerico
            );

            $tarifa = ImpuestoTarifa::where('codigo_impuesto', '2')
                ->where('codigo_porcentaje', $data['codigo_porcentaje_iva'])
                ->firstOrFail();

            $subtotal = round(array_reduce($data['motivos'], fn($acc, $m) => $acc + (float)$m['valor'], 0.0), 2);
            $porcentajeIva = (float) $tarifa->porcentaje;
            $montoIva = round($subtotal * ($porcentajeIva / 100), 2);
            $total = round($subtotal + $montoIva, 2);

            // subtotal_15 = base gravada (cualquier tarifa > 0)
            $subtotal15 = $porcentajeIva > 0 ? $subtotal : 0.0;
            $subtotal0  = $porcentajeIva > 0 ? 0.0 : $subtotal;

            $comprobante = Comprobante::create([
                'emisor_id' => $emisor->id,
                'cliente_id' => $data['cliente_id'],
                'comprobante_modificado_id' => $data['comprobante_id'] ?? null,
                'tipo_comprobante' => '05',
                'establecimiento' => $establecimiento,
                'punto_emision' => $puntoEmision,
                'secuencial' => $secuencial,
                'clave_acceso' => $claveAcceso,
                'fecha_emision' => $fechaEmision,
                'total_sin_impuestos' => $subtotal,
                'subtotal_15' => $subtotal15,
                'subtotal_0' => $subtotal0,
                'monto_iva' => $montoIva,
                'codigo_porcentaje_iva' => $tarifa->codigo_porcentaje,
                'tarifa_iva' => $tarifa->porcentaje,
                'importe_total' => $total,
                'estado_sri' => 'PENDIENTE',
            ]);

            foreach ($data['motivos'] as $motivo) {
                $comprobante->motivos()->create([
                    'razon' => $motivo['razon'],
                    'valor' => $motivo['valor'],
                ]);
            }

            return $comprobante;
        });

        $this->procesarSri($comprobante);

        return $comprobante;
    }

    public function procesarSri(Comprobante $comprobante): void
    {
        $password = null;

        try {
            $emisor = $comprobante->emisor;

            $p12Relativo = $emisor->p12_path ?? $emisor->firma_p12_path ?? $emisor->firma_path;
            if (! $p12Relativo) {
                throw new \Exception('El emisor no tiene configurada la ruta del archivo de firma digital (.p12).');
            }

            $p12Fullpath = Storage::exists($p12Relativo)
                ? Storage::path($p12Relativo)
                : (file_exists($p12Relativo) ? $p12Relativo : null);

            if (! $p12Fullpath || ! file_exists($p12Fullpath)) {
                throw new \Exception("No se encontró el archivo .p12 en storage: {$p12Relativo}");
            }

            $password = ! empty($emisor->p12_password)
                ? decrypt($emisor->p12_password)
                : $emisor->clave_p12;

            if (empty($password)) {
                throw new \Exception('La contraseña de la firma .p12 está vacía.');
            }

            // 1. Generar XML sin firmar y guardar en disco
            $xmlString = $this->xmlBuilder->build($comprobante);
            $relXmlGenerado = "sri/xml_generados/{$comprobante->clave_acceso}.xml";
            Storage::put($relXmlGenerado, $xmlString);

            // 2. Firmar XML y guardar en disco
            $xmlFirmado = $this->signatureService->firmarXml($xmlString, $p12Fullpath, $password);
            $relXmlFirmado = "sri/xml_firmados/{$comprobante->clave_acceso}_firmado.xml";
            Storage::put($relXmlFirmado, $xmlFirmado);

            // 3. Guardar rutas y despachar a la cola
            $comprobante->update([
                'xml_generado_path' => $relXmlGenerado,
                'xml_firmado_path' => $relXmlFirmado,
                'estado_sri' => 'EN_COLA',
            ]);

            ProcesarComprobanteSriJob::dispatch($comprobante);

        } catch (\Exception $e) {
            $mensaje = $password ? str_replace($password, '********', $e->getMessage()) : $e->getMessage();

            $comprobante->update([
                'estado_sri' => 'ERROR',
                'mensajes_sri' => json_encode([$mensaje], JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
}
