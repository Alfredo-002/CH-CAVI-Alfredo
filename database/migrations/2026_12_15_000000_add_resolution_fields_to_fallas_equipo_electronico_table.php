<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fallas_equipo_electronico', function (Blueprint $table): void {
            // ¿Fue resuelta esta falla?
            $table->boolean('solucionado')->default(false)->after('fecha');

            // Fecha en que se registró la solución (nula mientras esté pendiente).
            $table->date('fecha_solucion')->nullable()->after('solucionado');

            // Descripción de la acción correctiva aplicada.
            $table->text('solucion')->nullable()->after('fecha_solucion');
        });
    }

    public function down(): void
    {
        Schema::table('fallas_equipo_electronico', function (Blueprint $table): void {
            $table->dropColumn(['solucionado', 'fecha_solucion', 'solucion']);
        });
    }
};
