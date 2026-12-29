<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->string('codigo_porcentaje_iva', 4)->nullable();
            $table->decimal('tarifa_iva', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropColumn(['codigo_porcentaje_iva', 'tarifa_iva']);
        });
    }
};
