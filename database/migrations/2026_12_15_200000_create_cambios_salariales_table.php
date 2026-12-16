<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cambios_salariales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('historial_trabajador_id')
                ->constrained('historial_trabajadores')
                ->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('salario_base_anterior', 10, 2);
            $table->decimal('salario_diario_anterior', 10, 2);
            $table->decimal('salario_base_nuevo', 10, 2);
            $table->decimal('salario_diario_nuevo', 10, 2);
            $table->date('fecha_efectiva');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(
                ['historial_trabajador_id', 'fecha_efectiva'],
                'cambios_salariales_historial_fecha_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cambios_salariales');
    }
};
