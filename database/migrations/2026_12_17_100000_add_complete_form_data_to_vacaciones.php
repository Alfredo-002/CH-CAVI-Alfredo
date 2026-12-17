<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacaciones', function (Blueprint $table): void {
            $table->date('fecha_regreso')->nullable()->after('fecha_fin');
        });

        Schema::create('vacacion_periodos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vacacion_id')->constrained('vacaciones')->cascadeOnDelete();
            $table->foreignId('trabajador_id')->constrained('trabajadors');
            $table->unsignedTinyInteger('numero');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->date('fecha_regreso');
            $table->timestamps();

            $table->unique(['vacacion_id', 'numero']);
            $table->index(['trabajador_id', 'fecha_inicio', 'fecha_fin']);
        });

        Schema::create('vacacion_dias_cuenta', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vacacion_id')->constrained('vacaciones')->cascadeOnDelete();
            $table->foreignId('trabajador_id')->constrained('trabajadors');
            $table->unsignedTinyInteger('numero');
            $table->date('fecha');
            $table->timestamps();

            $table->unique(['vacacion_id', 'numero']);
            $table->unique(['trabajador_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacacion_dias_cuenta');
        Schema::dropIfExists('vacacion_periodos');

        Schema::table('vacaciones', function (Blueprint $table): void {
            $table->dropColumn('fecha_regreso');
        });
    }
};
