<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones.
     */
    public function up(): void
    {
        // 1. Catálogo Código Sustento Tributario ATS (Anexo Transaccional Simplificado)
        Schema::create('sustento_tributarios', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 2)->unique(); // Ej: '01', '02', '12'
            $table->string('descripcion');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Catálogo Conceptos de Retención SRI (Tablas 19 y 20: Renta, IVA, ISD)
        Schema::create('concepto_retencions', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_impuesto', 1); // 1: Renta, 2: IVA, 6: ISD
            $table->string('codigo_retencion', 5); // Ej: '312', '3440', '2', '4586'
            $table->string('descripcion');
            $table->decimal('porcentaje', 5, 2);
            $table->boolean('es_autorretencion')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['codigo_impuesto', 'codigo_retencion']);
        });

        // 3. Catálogo Formas de Pago SRI (Tabla 24)
        Schema::create('forma_pagos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 2)->unique(); // Ej: '01', '19', '20'
            $table->string('descripcion');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 4. Ampliar comprobantes para soportar metadatos ATS v2.0.0 y autorretenciones
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->foreignId('cliente_id')->nullable()->change();
            $table->json('metadata_ats')->nullable()->after('periodo_fiscal');
        });

        // 5. Ampliar retencion_detalles con datos del documento sustento ATS v2.0.0
        Schema::table('retencion_detalles', function (Blueprint $table) {
            $table->string('num_aut_doc_sustento', 49)->nullable()->after('fecha_emision_doc_sustento');
            $table->string('pago_loc_ext', 2)->default('01')->after('num_aut_doc_sustento');
            $table->decimal('total_sin_impuestos_sustento', 12, 2)->default(0.00)->after('pago_loc_ext');
            $table->string('codigo_porcentaje_iva_sustento', 4)->default('4')->after('total_sin_impuestos_sustento');
            $table->decimal('tarifa_iva_sustento', 5, 2)->default(15.00)->after('codigo_porcentaje_iva_sustento');
            $table->decimal('valor_iva_sustento', 12, 2)->default(0.00)->after('tarifa_iva_sustento');
            $table->decimal('importe_total_sustento', 12, 2)->default(0.00)->after('valor_iva_sustento');
            $table->string('forma_pago_sustento', 2)->default('20')->after('importe_total_sustento');
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::table('retencion_detalles', function (Blueprint $table) {
            $table->dropColumn([
                'num_aut_doc_sustento',
                'pago_loc_ext',
                'total_sin_impuestos_sustento',
                'codigo_porcentaje_iva_sustento',
                'tarifa_iva_sustento',
                'valor_iva_sustento',
                'importe_total_sustento',
                'forma_pago_sustento',
            ]);
        });

        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropColumn('metadata_ats');
        });

        Schema::dropIfExists('forma_pagos');
        Schema::dropIfExists('concepto_retencions');
        Schema::dropIfExists('sustento_tributarios');
    }
};
