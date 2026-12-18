<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_afiliatorios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trabajador_id')->constrained('trabajadors');
            $table->foreignId('empresa_id')->constrained('empresas');
            $table->string('tipo', 50);
            $table->date('fecha_movimiento');
            $table->string('registro_patronal', 100)->nullable();
            $table->decimal('salario', 10, 2)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_afiliatorios');
    }
};
