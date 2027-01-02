<?php

namespace Tests\Feature;

use App\Jobs\EnviarComprobanteSriJob;
use App\Jobs\ProcesarComprobanteSriJob;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Emisor;
use App\Services\Sri\SriService;
use Database\Seeders\SriCatalogosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutorizacionEnviaCorreoTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_autorizar_guarda_el_xml_y_encola_el_correo(): void
    {
        Queue::fake();
        Storage::fake();
        $this->seed(SriCatalogosSeeder::class);

        $emisor = Emisor::create([
            'ruc' => '0999999999001', 'razon_social' => 'Empresa de prueba', 'dir_matriz' => 'Guayaquil',
        ])->refresh();
        $cliente = Cliente::create([
            'tipo_identificacion_codigo' => '05', 'identificacion' => '0999999999', 'razon_social' => 'Cliente',
        ]);
        $comprobante = Comprobante::create([
            'emisor_id' => $emisor->id, 'cliente_id' => $cliente->id, 'tipo_comprobante' => '01',
            'establecimiento' => '001', 'punto_emision' => '001', 'secuencial' => '000000001',
            'clave_acceso' => str_repeat('3', 49), 'fecha_emision' => '2027-01-01',
            'total_sin_impuestos' => 100, 'importe_total' => 115,
            'estado_sri' => 'EN_COLA', 'xml_firmado_path' => 'sri/firmado.xml',
        ]);
        Storage::put('sri/firmado.xml', '<factura/>');

        $sri = $this->mock(SriService::class);
        $sri->shouldReceive('enviarComprobante')->andReturn(['estado' => 'RECIBIDA', 'errores' => []]);
        $sri->shouldReceive('autorizarComprobante')->andReturn([
            'estado' => 'AUTORIZADO', 'numeroAutorizacion' => str_repeat('3', 49),
            'fechaAutorizacion' => '2027-01-01T10:00:00-05:00', 'comprobante' => '<factura/>', 'errores' => [],
        ]);

        (new ProcesarComprobanteSriJob($comprobante))->handle($sri);

        Queue::assertPushed(EnviarComprobanteSriJob::class, fn ($job) => $job->comprobanteId === $comprobante->id);
        Storage::assertExists($comprobante->refresh()->xml_autorizado_path);
        $this->assertSame(str_repeat('3', 49), $comprobante->numero_autorizacion);
    }
}
