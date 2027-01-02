<?php

namespace App\Services;

use App\Models\GuiaRemision;
use App\Services\Sri\EmisionElectronica;
use App\Services\Sri\NumeracionSri;
use Illuminate\Support\Facades\DB;

class GuiaRemisionService
{
    public function __construct(
        protected NumeracionSri $numeracion,
        protected EmisionElectronica $emision
    ) {}

    public function crearGuia(array $data): GuiaRemision
    {
        $guia = DB::transaction(function () use ($data) {
            $secuencial = $this->numeracion->siguienteSecuencial(
                GuiaRemision::where('emisor_id', $data['emisor_id'])
                    ->where('establecimiento', $data['establecimiento'])
                    ->where('punto_emision', $data['punto_emision'])
            );

            $guia = GuiaRemision::create([
                'emisor_id' => $data['emisor_id'],
                'cliente_id' => $data['cliente_id'],
                'comprobante_id' => $data['comprobante_id'] ?? null,
                'establecimiento' => $data['establecimiento'],
                'punto_emision' => $data['punto_emision'],
                'secuencial' => $secuencial,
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
        if (empty($guia->clave_acceso)) {
            $guia->update([
                'clave_acceso' => $this->numeracion->claveAcceso(
                    $guia->emisor, '06', $guia->fecha_emision,
                    $guia->establecimiento, $guia->punto_emision, $guia->secuencial
                ),
            ]);
        }

        $this->emision->firmarYEncolar($guia);
    }
}
