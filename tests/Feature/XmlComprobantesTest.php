<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Emisor;
use App\Services\Xml\XmlFacturaBuilder;
use Database\Seeders\SriCatalogosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XmlComprobantesTest extends TestCase
{
    use RefreshDatabase;

    public function test_factura_declara_descuento_propina_y_tarifas(): void
    {
        $this->seed(SriCatalogosSeeder::class);

        $emisor = Emisor::create([
            'ruc' => '0999999999001', 'razon_social' => 'Empresa de prueba', 'dir_matriz' => 'Guayaquil',
        ])->refresh();
        $cliente = Cliente::create([
            'tipo_identificacion_codigo' => '05', 'identificacion' => '0999999999', 'razon_social' => 'Cliente',
        ]);
        $factura = Comprobante::create([
            'emisor_id' => $emisor->id, 'cliente_id' => $cliente->id, 'tipo_comprobante' => '01',
            'establecimiento' => '001', 'punto_emision' => '001', 'secuencial' => '000000001',
            'clave_acceso' => str_repeat('1', 49), 'fecha_emision' => '2026-12-29',
            'total_sin_impuestos' => 190, 'propina' => 1, 'importe_total' => 210,
        ]);

        foreach ([['4', 15, 90, 13.5, 10], ['5', 5, 100, 5.5, 0]] as [$codigo, $tarifa, $base, $iva, $descuento]) {
            $factura->detalles()->create([
                'codigo_principal' => 'P'.$codigo, 'descripcion' => 'Producto', 'cantidad' => 1,
                'precio_unitario' => $base + $descuento, 'descuento' => $descuento,
                'precio_total_sin_impuesto' => $base, 'codigo_impuesto' => '2', 'codigo_porcentaje' => $codigo,
                'tarifa' => $tarifa, 'base_imponible' => $base, 'valor_impuesto' => $iva,
            ]);
        }

        $xml = simplexml_load_string(app(XmlFacturaBuilder::class)->generarXml($factura));

        $this->assertSame('10.00', (string) $xml->infoFactura->totalDescuento);
        $this->assertSame('1.00', (string) $xml->infoFactura->propina);

        $codigos = [];
        foreach ($xml->infoFactura->totalConImpuestos->totalImpuesto as $total) {
            $codigos[] = (string) $total->codigoPorcentaje;
        }
        $this->assertSame(['4', '5'], $codigos);
    }
}
