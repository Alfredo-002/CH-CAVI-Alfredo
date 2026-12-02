<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipos_seguridad', function (Blueprint $table): void {
            $table->string('talla_requerida', 20)->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('datos_epp_trs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trabajador_id')->unique()->constrained('trabajadors');
            $table->string('talla_zapatos', 5)->nullable();
            $table->string('talla_overol', 5)->nullable();
            $table->string('talla_camisa', 5)->nullable();
            $table->string('talla_pantalon', 5)->nullable();
            $table->string('talla_chaleco', 5)->nullable();
            $table->string('talla_guantes', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('inventario_epps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipo_seguridad_id')->constrained('equipos_seguridad');
            $table->string('talla', 5)->nullable();
            $table->unsignedInteger('existencia')->default(0);
            $table->timestamps();
            $table->unique(['equipo_seguridad_id', 'talla']);
        });

        Schema::table('epp_asignados', function (Blueprint $table): void {
            $table->foreignId('inventario_epp_id')
                ->nullable()
                ->constrained('inventario_epps');
        });
    }

    public function down(): void
    {
        Schema::table('epp_asignados', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('inventario_epp_id');
        });

        Schema::dropIfExists('inventario_epps');
        Schema::dropIfExists('datos_epp_trs');

        Schema::table('equipos_seguridad', function (Blueprint $table): void {
            $table->dropColumn(['talla_requerida', 'activo']);
        });
    }
};
