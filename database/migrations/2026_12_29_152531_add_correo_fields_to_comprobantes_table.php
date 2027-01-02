<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->timestamp('correo_enviado_at')->nullable()->after('pdf_ride_path');
            $table->string('correo_estado', 20)->nullable()->after('correo_enviado_at');
            $table->text('correo_error')->nullable()->after('correo_estado');
        });
    }

    public function down(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropColumn(['correo_enviado_at', 'correo_estado', 'correo_error']);
        });
    }
};
