<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Incluye emisor_id: cada empresa (futuro tenant) numera por separado.
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->unique(
                ['emisor_id', 'tipo_comprobante', 'establecimiento', 'punto_emision', 'secuencial'],
                'comprobantes_secuencial_unico'
            );
        });

        Schema::table('guia_remisions', function (Blueprint $table) {
            $table->unique(
                ['emisor_id', 'establecimiento', 'punto_emision', 'secuencial'],
                'guias_secuencial_unico'
            );
        });
    }

    public function down(): void
    {
        Schema::table('comprobantes', fn (Blueprint $table) => $table->dropUnique('comprobantes_secuencial_unico'));
        Schema::table('guia_remisions', fn (Blueprint $table) => $table->dropUnique('guias_secuencial_unico'));
    }
};
