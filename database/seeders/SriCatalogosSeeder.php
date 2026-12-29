<?php

namespace Database\Seeders;

use App\Models\ConceptoRetencion;
use App\Models\FormaPago;
use App\Models\ImpuestoTarifa;
use App\Models\SustentoTributario;
use App\Models\TipoComprobante;
use App\Models\TipoIdentificacion;
use Illuminate\Database\Seeder;

class SriCatalogosSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tipos de Comprobantes según el SRI (Tabla 3 y Tabla ATS)
        $comprobantes = [
            ['codigo' => '01', 'descripcion' => 'Factura', 'activo' => true],
            ['codigo' => '03', 'descripcion' => 'Liquidación de compra de bienes y prestación de servicios', 'activo' => true],
            ['codigo' => '04', 'descripcion' => 'Nota de Crédito', 'activo' => true],
            ['codigo' => '05', 'descripcion' => 'Nota de Débito', 'activo' => true],
            ['codigo' => '06', 'descripcion' => 'Guía de Remisión', 'activo' => true],
            ['codigo' => '07', 'descripcion' => 'Comprobante de Retención', 'activo' => true],
            ['codigo' => '12', 'descripcion' => 'Documentos emitidos por Instituciones Financieras', 'activo' => true],
            ['codigo' => '19', 'descripcion' => 'Comprobantes de Pago de Cuotas o Aportes', 'activo' => true],
            ['codigo' => '41', 'descripcion' => 'Comprobante de venta emitido por reembolso', 'activo' => true],
            ['codigo' => '42', 'descripcion' => 'Documento retención presuntiva / Autorretención', 'activo' => true],
        ];

        foreach ($comprobantes as $comp) {
            TipoComprobante::updateOrCreate(['codigo' => $comp['codigo']], $comp);
        }

        // 2. Tarifas de IVA según Ficha Técnica Tabla 17
        $tarifasIva = [
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '0',  'descripcion' => '0%', 'porcentaje' => 0.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '2',  'descripcion' => '12%', 'porcentaje' => 12.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '3',  'descripcion' => '14%', 'porcentaje' => 14.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '4',  'descripcion' => '15%', 'porcentaje' => 15.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '5',  'descripcion' => '5%', 'porcentaje' => 5.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '6',  'descripcion' => 'No Objeto de Impuesto', 'porcentaje' => 0.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '7',  'descripcion' => 'Exento de IVA', 'porcentaje' => 0.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '8',  'descripcion' => 'IVA Diferenciado', 'porcentaje' => 0.00, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_porcentaje' => '10', 'descripcion' => '13%', 'porcentaje' => 13.00, 'activo' => true],
        ];

        foreach ($tarifasIva as $tarifa) {
            ImpuestoTarifa::updateOrCreate(['codigo_porcentaje' => $tarifa['codigo_porcentaje']], $tarifa);
        }

        // 3. Tipos de Identificación (Tabla 6)
        $tiposIdentificacion = [
            ['codigo' => '04', 'descripcion' => 'RUC', 'activo' => true],
            ['codigo' => '05', 'descripcion' => 'CEDULA', 'activo' => true],
            ['codigo' => '06', 'descripcion' => 'PASAPORTE', 'activo' => true],
            ['codigo' => '07', 'descripcion' => 'CONSUMIDOR FINAL', 'activo' => true],
            ['codigo' => '08', 'descripcion' => 'IDENTIFICACION DEL EXTERIOR', 'activo' => true],
        ];

        foreach ($tiposIdentificacion as $tipo) {
            TipoIdentificacion::updateOrCreate(['codigo' => $tipo['codigo']], $tipo);
        }

        // 4. Sustentos Tributarios ATS (Anexo 10 - Retenciones v2.0.0)
        $sustentos = [
            ['codigo' => '01', 'descripcion' => '01 - Crédito Tributario para declaración de IVA (servicios y bienes distintos de inventarios y activos fijos)', 'activo' => true],
            ['codigo' => '02', 'descripcion' => '02 - Costo o Gasto para declaración de IR (servicios y bienes distintos de inventarios y activos fijos)', 'activo' => true],
            ['codigo' => '03', 'descripcion' => '03 - Activo Fijo - Crédito Tributario para declaración de IVA', 'activo' => true],
            ['codigo' => '04', 'descripcion' => '04 - Activo Fijo - Costo o Gasto para declaración de IR', 'activo' => true],
            ['codigo' => '05', 'descripcion' => '05 - Liquidación Gastos de Viaje, hospedaje y alimentación Gastos IR', 'activo' => true],
            ['codigo' => '06', 'descripcion' => '06 - Inventario - Crédito Tributario para declaración de IVA', 'activo' => true],
            ['codigo' => '07', 'descripcion' => '07 - Inventario - Costo o Gasto para declaración de IR', 'activo' => true],
            ['codigo' => '08', 'descripcion' => '08 - Valor pagado para solicitar Reembolso de Gasto (intermediario)', 'activo' => true],
            ['codigo' => '10', 'descripcion' => '10 - Distribución de Dividendos, Beneficios o Utilidades', 'activo' => true],
            ['codigo' => '12', 'descripcion' => '12 - Impuestos y retenciones presuntivos / Autorretenciones (Anexo 19)', 'activo' => true],
        ];

        foreach ($sustentos as $sustento) {
            SustentoTributario::updateOrCreate(['codigo' => $sustento['codigo']], $sustento);
        }

        // 5. Formas de Pago SRI (Tabla 24)
        $formasPago = [
            ['codigo' => '20', 'descripcion' => '20 - Otros con utilización del sistema financiero', 'activo' => true],
            ['codigo' => '01', 'descripcion' => '01 - Sin utilización del sistema financiero', 'activo' => true],
            ['codigo' => '15', 'descripcion' => '15 - Compensación de deudas', 'activo' => true],
            ['codigo' => '16', 'descripcion' => '16 - Tarjeta de débito', 'activo' => true],
            ['codigo' => '19', 'descripcion' => '19 - Tarjeta de crédito', 'activo' => true],
            ['codigo' => '21', 'descripcion' => '21 - Endoso de títulos', 'activo' => true],
        ];

        foreach ($formasPago as $forma) {
            FormaPago::updateOrCreate(['codigo' => $forma['codigo']], $forma);
        }

        // 6. Conceptos de Retención SRI (Tabla 19 y Tabla 20: Renta=1, IVA=2, ISD=6)
        $conceptosRetencion = [
            ['codigo_impuesto' => '1', 'codigo_retencion' => '303',  'descripcion' => 'Honorarios profesionales relacionados con título profesional', 'porcentaje' => 10.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '304',  'descripcion' => 'Servicios predomina el intelecto', 'porcentaje' => 8.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '307',  'descripcion' => 'Servicios predomina la mano de obra', 'porcentaje' => 2.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '309',  'descripcion' => 'Servicios medios de comunicación y publicidad', 'porcentaje' => 2.75, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '310',  'descripcion' => 'Transporte privado de pasajeros o público/privado de carga', 'porcentaje' => 1.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '312',  'descripcion' => 'Transferencia de bienes muebles de naturaleza corporal', 'porcentaje' => 1.75, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '320',  'descripcion' => 'Arrendamiento bienes inmuebles', 'porcentaje' => 8.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '332',  'descripcion' => 'Pagos de bienes o servicios no sujetos a retención', 'porcentaje' => 0.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '343',  'descripcion' => 'Otras retenciones aplicables el 1% (RIMPE Emprendedor)', 'porcentaje' => 1.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '3440', 'descripcion' => 'Otras retenciones aplicables el 2.75%', 'porcentaje' => 2.75, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '350',  'descripcion' => 'Otras autorretenciones', 'porcentaje' => 1.75, 'es_autorretencion' => true, 'activo' => true],
            ['codigo_impuesto' => '1', 'codigo_retencion' => '3481', 'descripcion' => 'Autorretenciones Sociedades Grandes Contribuyentes', 'porcentaje' => 4.00, 'es_autorretencion' => true, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '9',    'descripcion' => 'Retención IVA 10%', 'porcentaje' => 10.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '10',   'descripcion' => 'Retención IVA 20%', 'porcentaje' => 20.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '1',    'descripcion' => 'Retención IVA 30% (Bienes)', 'porcentaje' => 30.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '11',   'descripcion' => 'Retención IVA 50%', 'porcentaje' => 50.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '2',    'descripcion' => 'Retención IVA 70% (Servicios)', 'porcentaje' => 70.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '3',    'descripcion' => 'Retención IVA 100%', 'porcentaje' => 100.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '7',    'descripcion' => 'Retención IVA 0% (Retención en cero)', 'porcentaje' => 0.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '2', 'codigo_retencion' => '8',    'descripcion' => 'No procede retención IVA (0%)', 'porcentaje' => 0.00, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '6', 'codigo_retencion' => '4586', 'descripcion' => 'ISD 2.5%', 'porcentaje' => 2.50, 'es_autorretencion' => false, 'activo' => true],
            ['codigo_impuesto' => '6', 'codigo_retencion' => '4580', 'descripcion' => 'ISD 5%', 'porcentaje' => 5.00, 'es_autorretencion' => false, 'activo' => true],
        ];

        foreach ($conceptosRetencion as $concepto) {
            ConceptoRetencion::updateOrCreate(
                [
                    'codigo_impuesto' => $concepto['codigo_impuesto'],
                    'codigo_retencion' => $concepto['codigo_retencion'],
                ],
                $concepto
            );
        }
    }
}