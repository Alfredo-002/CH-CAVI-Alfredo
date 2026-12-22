<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->date('fecha_registro')->nullable()->after('fecha_inicio');
            $table->string('documento_path')->nullable();
            $table->date('fecha_inicio')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->dropColumn(['fecha_registro', 'documento_path']);
        });
    }
};
