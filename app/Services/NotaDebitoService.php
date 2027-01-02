<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\Emisor;
use App\Models\ImpuestoTarifa;
use App\Services\Sri\EmisionElectronica;
use App\Services\Sri\NumeracionSri;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotaDebitoService
{
    public function __construct(
        protected NumeracionSri $numeracion,
        protected EmisionElectronica $emision
    ) {}

    public function crear(array $data): Comprobante
    {
        $comprobante = DB::transaction(function () use ($data) {
            $emisor = Emisor::findOrFail($data['emisor_id']);
            $facturaOrigen = Comprobante::find($data['comprobante_id'] ?? null);

            $establecimiento = $emisor->codigo_establecimiento ?? $emisor->establecimiento ?? $facturaOrigen?->establecimiento ?? '001';
            $puntoEmision = $emisor->punto_emision ?? $facturaOrigen?->punto_emision ?? '001';

            $fechaEmision = $data['fecha_emision'] ?? now()->toDateString();

            $secuencial = $this->numeracion->siguienteSecuencial(
                Comprobante::where('emisor_id', $emisor->id)
                    ->where('tipo_comprobante', '05')
                    ->where('establecimiento', $establecimiento)
                    ->where('punto_emision', $puntoEmision)
            );

            $claveAcceso = $this->numeracion->claveAcceso(
                $emisor, '05', $fechaEmision, $establecimiento, $puntoEmision, $secuencial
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

        $this->emision->firmarYEncolar($comprobante);

        return $comprobante;
    }
}
