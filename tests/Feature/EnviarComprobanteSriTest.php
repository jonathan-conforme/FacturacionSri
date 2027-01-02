<?php

namespace Tests\Feature;

use App\Jobs\EnviarComprobanteSriJob;
use App\Mail\ComprobanteSriMail;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Emisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnviarComprobanteSriTest extends TestCase
{
    use RefreshDatabase;

    private function crearEmisorDemo(): Emisor
    {
        return Emisor::forceCreate([
            'ruc' => '0999999999001',
            'razon_social' => 'Empresa Demo S.A.',
            'dir_matriz' => 'Av. Principal 123',
            'codigo_establecimiento' => '001',
            'punto_emision' => '001',
            'ambiente' => '1',
        ]);
    }

    private function crearClienteDemo(): Cliente
    {
        if (Schema::hasTable('tipo_identificacions')) {
            $columns = Schema::getColumnListing('tipo_identificacions');
            $row = [];

            if (in_array('codigo', $columns, true)) {
                $row['codigo'] = '05';
            }

            foreach (['descripcion', 'detalle', 'nombre', 'name', 'tipo'] as $labelCol) {
                if (in_array($labelCol, $columns, true)) {
                    $row[$labelCol] = 'Cedula';
                    break;
                }
            }

            if (in_array('created_at', $columns, true)) {
                $row['created_at'] = now();
            }
            if (in_array('updated_at', $columns, true)) {
                $row['updated_at'] = now();
            }

            if (! empty($row)) {
                DB::table('tipo_identificacions')->insertOrIgnore($row);
            }
        }

        return Cliente::forceCreate([
            'tipo_identificacion_codigo' => '05',
            'identificacion' => '0999999999',
            'razon_social' => 'Cliente Demo',
            'email' => 'cliente@ejemplo.com',
        ]);
    }

    public function test_envia_correo_con_pdf_y_xml_cuando_esta_autorizado(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Mail::fake();

        $emisor = $this->crearEmisorDemo();
        $cliente = $this->crearClienteDemo();

        $clave = str_repeat('1', 49);
        $xmlPath = "sri/xml_autorizados/{$clave}.xml";
        $pdfPath = "sri/rides/RIDE_{$clave}.pdf";

        Storage::disk('local')->put($xmlPath, '<autorizacion><estado>AUTORIZADO</estado></autorizacion>');
        Storage::disk('local')->put($pdfPath, '%PDF-1.4 fake ride');

        $comprobante = Comprobante::forceCreate([
            'emisor_id' => $emisor->id,
            'cliente_id' => $cliente->id,
            'tipo_comprobante' => '01',
            'establecimiento' => '001',
            'punto_emision' => '001',
            'secuencial' => '000000001',
            'clave_acceso' => $clave,
            'fecha_emision' => now(),
            'total_sin_impuestos' => 100.00,
            'subtotal_15' => 100.00,
            'subtotal_0' => 0.00,
            'monto_iva' => 15.00,
            'propina' => 0.00,
            'importe_total' => 115.00,
            'estado_sri' => 'AUTORIZADO',
            'xml_firmado_path' => $xmlPath,
            'pdf_ride_path' => $pdfPath,
        ]);

        (new EnviarComprobanteSriJob($comprobante->id))->handle(app(\App\Services\RidePdfService::class));

        Mail::assertSent(ComprobanteSriMail::class, function (ComprobanteSriMail $mail) use ($clave) {
            $names = collect($mail->attachments())->map(fn ($a) => $a->as)->all();

            return $mail->hasTo('cliente@ejemplo.com')
                && in_array("RIDE_{$clave}.pdf", $names, true)
                && in_array("{$clave}.xml", $names, true);
        });

        if (Schema::hasColumn('comprobantes', 'correo_estado')) {
            $this->assertDatabaseHas('comprobantes', [
                'id' => $comprobante->id,
                'correo_estado' => 'ENVIADO',
            ]);
        }
    }

    public function test_no_envia_correo_si_no_esta_autorizado(): void
    {
        Mail::fake();

        $emisor = $this->crearEmisorDemo();
        $cliente = $this->crearClienteDemo();

        $clave = str_repeat('2', 49);

        $comprobante = Comprobante::forceCreate([
            'emisor_id' => $emisor->id,
            'cliente_id' => $cliente->id,
            'tipo_comprobante' => '01',
            'establecimiento' => '001',
            'punto_emision' => '001',
            'secuencial' => '000000002',
            'clave_acceso' => $clave,
            'fecha_emision' => now(),
            'total_sin_impuestos' => 100.00,
            'subtotal_15' => 100.00,
            'subtotal_0' => 0.00,
            'monto_iva' => 15.00,
            'propina' => 0.00,
            'importe_total' => 115.00,
            'estado_sri' => 'EN_COLA',
        ]);

        (new EnviarComprobanteSriJob($comprobante->id))->handle(app(\App\Services\RidePdfService::class));

        Mail::assertNothingSent();
    }
}
