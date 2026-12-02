<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias_equipos_electronicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_electronico_id')
                ->constrained('equipos_electronicos');
            $table->string('tipo', 15);
            $table->date('fecha');
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['equipo_electronico_id', 'fecha'], 'inc_equipo_fecha_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias_equipos_electronicos');
    }
};
