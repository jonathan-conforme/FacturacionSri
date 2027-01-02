<?php

namespace Tests\Feature;

use App\Jobs\ProcesarComprobanteSriJob;
use App\Models\Cliente;
use App\Models\Emisor;
use App\Services\FacturaService;
use App\Services\Sri\SignatureService;
use Database\Seeders\SriCatalogosSeeder;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmisionElectronicaTest extends TestCase
{
    use RefreshDatabase;

    private array $datos;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake();
        $this->seed(SriCatalogosSeeder::class);
        Storage::put('certificados/demo.p12', 'demo');

        Emisor::create([
            'ruc' => '0999999999001', 'razon_social' => 'Empresa de prueba', 'dir_matriz' => 'Guayaquil',
            'p12_path' => 'certificados/demo.p12', 'p12_password' => encrypt('secreto123'),
        ]);
        $cliente = Cliente::create([
            'tipo_identificacion_codigo' => '05', 'identificacion' => '0999999999', 'razon_social' => 'Cliente',
        ]);

        $this->datos = [
            'cliente_id' => $cliente->id,
            'fecha_emision' => '2027-01-01',
            'items' => [[
                'codigo_principal' => 'P1', 'descripcion' => 'Producto', 'cantidad' => 1,
                'precio_unitario' => 100, 'codigo_porcentaje' => '4',
            ]],
        ];
    }

    public function test_emite_facturas_con_secuencial_consecutivo_y_las_encola(): void
    {
        $this->mock(SignatureService::class)->shouldReceive('firmarXml')->andReturn('<firmado/>');
        $servicio = app(FacturaService::class);

        $primera = $servicio->crearYProcesarFactura($this->datos);
        $segunda = $servicio->crearYProcesarFactura($this->datos);

        $this->assertSame('000000001', $primera->secuencial);
        $this->assertSame('000000002', $segunda->secuencial);
        $this->assertSame('EN_COLA', $segunda->estado_sri);
        $this->assertSame(49, strlen($segunda->clave_acceso));
        Queue::assertPushed(ProcesarComprobanteSriJob::class, 2);
    }

    public function test_si_falla_la_firma_queda_en_error_sin_exponer_la_clave(): void
    {
        $this->mock(SignatureService::class)
            ->shouldReceive('firmarXml')->andThrow(new Exception('fallo con secreto123'));

        $factura = app(FacturaService::class)->crearYProcesarFactura($this->datos);

        $this->assertSame('ERROR', $factura->estado_sri);
        $this->assertStringNotContainsString('secreto123', $factura->mensajes_sri);
        Queue::assertNothingPushed();
    }
}
