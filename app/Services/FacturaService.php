<?php

namespace App\Services;

use App\Models\Comprobante;
use App\Models\Emisor;
use App\Models\ImpuestoTarifa;
use App\Services\Sri\EmisionElectronica;
use App\Services\Sri\NumeracionSri;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FacturaService
{
    public function __construct(
        protected NumeracionSri $numeracion,
        protected EmisionElectronica $emision
    ) {}

    public function crearYProcesarFactura(array $data): Comprobante
    {
        $factura = DB::transaction(function () use ($data) {
            $emisor = Emisor::firstOrFail();

            // 1. Calcular totales
            $subtotal15 = 0;
            $subtotal0 = 0;
            $montoIva = 0;
            $totalSinImpuestos = 0;

            $itemsProcesados = [];

            foreach ($data['items'] as $item) {
                $tarifaObj = ImpuestoTarifa::where('codigo_porcentaje', $item['codigo_porcentaje'])->firstOrFail();

                $precioUnitario = $item['precio_unitario'];
                $cantidad = $item['cantidad'];
                $descuento = $item['descuento'] ?? 0;

                $precioTotalSinImpuesto = round(($precioUnitario * $cantidad) - $descuento, 2);
                $valorImpuesto = round($precioTotalSinImpuesto * ($tarifaObj->porcentaje / 100), 2);

                $totalSinImpuestos += $precioTotalSinImpuesto;

                if ($tarifaObj->porcentaje > 0) {
                    $subtotal15 += $precioTotalSinImpuesto;
                    $montoIva += $valorImpuesto;
                } else {
                    $subtotal0 += $precioTotalSinImpuesto;
                }

                $itemsProcesados[] = array_merge($item, [
                    'codigo_impuesto' => $tarifaObj->codigo_impuesto,
                    'tarifa' => $tarifaObj->porcentaje,
                    'precio_total_sin_impuesto' => $precioTotalSinImpuesto,
                    'base_imponible' => $precioTotalSinImpuesto,
                    'valor_impuesto' => $valorImpuesto,
                ]);
            }

            $propina = $data['propina'] ?? 0;
            $importeTotal = round($totalSinImpuestos + $montoIva + $propina, 2);

            // 2. Numeración
            $fechaEmision = Carbon::parse($data['fecha_emision']);

            $secuencial = $this->numeracion->siguienteSecuencial(
                Comprobante::where('emisor_id', $emisor->id)
                    ->where('tipo_comprobante', '01')
                    ->where('establecimiento', $emisor->codigo_establecimiento)
                    ->where('punto_emision', $emisor->punto_emision)
            );

            $claveAcceso = $this->numeracion->claveAcceso(
                $emisor, '01', $fechaEmision, $emisor->codigo_establecimiento, $emisor->punto_emision, $secuencial
            );

            // 3. Crear el registro del Comprobante (con la clave de acceso ya disponible)
            $comprobante = Comprobante::create([
                'emisor_id' => $emisor->id,
                'cliente_id' => $data['cliente_id'],
                'tipo_comprobante' => '01',
                'establecimiento' => $emisor->codigo_establecimiento,
                'punto_emision' => $emisor->punto_emision,
                'secuencial' => $secuencial,
                'clave_acceso' => $claveAcceso,
                'fecha_emision' => $fechaEmision,
                'total_sin_impuestos' => $totalSinImpuestos,
                'subtotal_15' => $subtotal15,
                'subtotal_0' => $subtotal0,
                'monto_iva' => $montoIva,
                'propina' => $propina,
                'importe_total' => $importeTotal,
                'estado_sri' => 'CREADO',
            ]);

            // 4. Guardar los detalles del comprobante
            foreach ($itemsProcesados as $det) {
                $comprobante->detalles()->create($det);
            }

            return $comprobante;
        });

        $this->emision->firmarYEncolar($factura);

        return $factura;
    }
}
