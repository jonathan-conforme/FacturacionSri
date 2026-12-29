<?php

namespace App\Services;

use App\Jobs\ProcesarComprobanteSriJob;
use App\Models\GuiaRemision;
use App\Services\Sri\SignatureService;
use App\Services\Sri\SriService;
use App\Services\Xml\XmlGuiaRemisionBuilder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GuiaRemisionService
{
    public function __construct(
        protected XmlGuiaRemisionBuilder $xmlBuilder,
        protected SignatureService $signatureService,
        protected SriService $sriService
    ) {}

    public function crearGuia(array $data): GuiaRemision
    {
        $guia = DB::transaction(function () use ($data) {
            $ultimoSecuencial = GuiaRemision::where('emisor_id', $data['emisor_id'])
                ->where('establecimiento', $data['establecimiento'])
                ->where('punto_emision', $data['punto_emision'])
                ->lockForUpdate()
                ->max('secuencial');

            $siguienteSecuencial = str_pad(((int) $ultimoSecuencial) + 1, 9, '0', STR_PAD_LEFT);

            $guia = GuiaRemision::create([
                'emisor_id' => $data['emisor_id'],
                'cliente_id' => $data['cliente_id'],
                'comprobante_id' => $data['comprobante_id'] ?? null,
                'establecimiento' => $data['establecimiento'],
                'punto_emision' => $data['punto_emision'],
                'secuencial' => $siguienteSecuencial,
                'fecha_emision' => $data['fecha_emision'],
                'dir_partida' => $data['dir_partida'],
                'tipo_identificacion_transportista' => $data['tipo_identificacion_transportista'],
                'identificacion_transportista' => $data['identificacion_transportista'],
                'razon_social_transportista' => $data['razon_social_transportista'],
                'placa' => strtoupper(trim($data['placa'])),
                'fecha_inicio_transporte' => $data['fecha_inicio_transporte'],
                'fecha_fin_transporte' => $data['fecha_fin_transporte'],
                'dir_destinatario' => $data['dir_destinatario'],
                'motivo_traslado' => $data['motivo_traslado'],
                'ruta' => $data['ruta'] ?? null,
                'cod_doc_sustento' => $data['cod_doc_sustento'] ?? '01',
                'num_doc_sustento' => $data['num_doc_sustento'] ?? null,
                'num_aut_doc_sustento' => $data['num_aut_doc_sustento'] ?? null,
                'fecha_emision_doc_sustento' => $data['fecha_emision_doc_sustento'] ?? null,
                'estado_sri' => 'CREADO',
            ]);

            foreach ($data['detalles'] as $detalle) {
                $guia->detalles()->create([
                    'codigo_interno' => $detalle['codigo_interno'],
                    'codigo_adicional' => $detalle['codigo_adicional'] ?? null,
                    'descripcion' => $detalle['descripcion'],
                    'cantidad' => $detalle['cantidad'],
                ]);
            }

            return $guia;
        });

        // Firma y envía a la cola automáticamente al crear
        $this->encolarParaSri($guia);

        return $guia;
    }

    public function encolarParaSri(GuiaRemision $guia): void
    {
        $guia->load('emisor');
        $emisor = $guia->emisor;
        $password = null;

        try {
            if (empty($guia->clave_acceso)) {
                $fechaEmision = Carbon::parse($guia->fecha_emision)->format('dmY');
                $codigoNumerico = str_pad((string) random_int(1, 99999999), 8, '0', STR_PAD_LEFT);

                $guia->clave_acceso = $this->sriService->generarClaveAcceso(
                    $fechaEmision,
                    '06',
                    $emisor->ruc,
                    (string) $emisor->ambiente,
                    str_pad($guia->establecimiento, 3, '0', STR_PAD_LEFT),
                    str_pad($guia->punto_emision, 3, '0', STR_PAD_LEFT),
                    str_pad($guia->secuencial, 9, '0', STR_PAD_LEFT),
                    $codigoNumerico
                );
            }

            $xmlContent = $this->xmlBuilder->generarXml($guia);
            $xmlGeneradoPath = "sri/xml_generados/{$guia->clave_acceso}.xml";
            Storage::put($xmlGeneradoPath, $xmlContent);

            $p12Path = Storage::path($emisor->p12_path);
            if (! file_exists($p12Path)) {
                throw new \Exception('El archivo de firma .p12 no existe en el servidor.');
            }

            $password = decrypt($emisor->p12_password);
            $xmlFirmado = $this->signatureService->firmarXml($xmlContent, $p12Path, $password);

            $xmlFirmadoPath = "sri/xml_firmados/{$guia->clave_acceso}_firmado.xml";
            Storage::put($xmlFirmadoPath, $xmlFirmado);

            $guia->update([
                'clave_acceso' => $guia->clave_acceso,
                'xml_generado_path' => $xmlGeneradoPath,
                'xml_firmado_path' => $xmlFirmadoPath,
                'estado_sri' => 'EN_COLA',
                'mensajes_sri' => null,
            ]);

            ProcesarComprobanteSriJob::dispatch($guia);
        } catch (\Throwable $e) {
            $mensaje = $password ? str_replace($password, '********', $e->getMessage()) : $e->getMessage();

            $guia->update([
                'estado_sri' => 'ERROR',
                'mensajes_sri' => json_encode([$mensaje], JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
}
