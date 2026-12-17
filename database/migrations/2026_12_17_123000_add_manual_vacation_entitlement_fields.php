<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacaciones', function (Blueprint $table): void {
            $table->date('fecha_considerada')->nullable();
            $table->unsignedSmallInteger('anios_considerados')->nullable();
            $table->unsignedSmallInteger('dias_autorizados')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vacaciones', function (Blueprint $table): void {
            $table->dropColumn([
                'fecha_considerada',
                'anios_considerados',
                'dias_autorizados',
            ]);
        });
    }
};
