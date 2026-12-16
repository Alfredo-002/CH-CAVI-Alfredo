<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cursos', function (Blueprint $table): void {
            $table->string('instructor')->nullable();
            $table->date('fecha')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->date('vigencia')->nullable();
            $table->string('constancia_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cursos', function (Blueprint $table): void {
            $table->dropColumn([
                'instructor',
                'fecha',
                'fecha_inicio',
                'fecha_fin',
                'vigencia',
                'constancia_path',
            ]);
        });
    }
};
