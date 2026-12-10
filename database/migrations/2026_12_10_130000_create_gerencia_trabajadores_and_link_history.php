<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gerencia_trabajadores', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 255);
            $table->timestamps();
        });

        Schema::table('historial_trabajadores', function (Blueprint $table): void {
            $table->foreignId('gerencia_trabajador_id')
                ->nullable()
                ->constrained('gerencia_trabajadores');
            $table->foreignId('gerencia_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (
            DB::table('gerencia_trabajadores')->exists()
            || DB::table('historial_trabajadores')->whereNotNull('gerencia_trabajador_id')->exists()
            || DB::table('historial_trabajadores')->whereNull('gerencia_id')->exists()
        ) {
            throw new RuntimeException(
                'No se puede revertir la separación de gerencias: hay datos organizacionales o historiales que dependen de ella.'
            );
        }

        Schema::table('historial_trabajadores', function (Blueprint $table): void {
            $table->dropForeign(['gerencia_trabajador_id']);
            $table->dropColumn('gerencia_trabajador_id');
            $table->foreignId('gerencia_id')->nullable(false)->change();
        });

        Schema::drop('gerencia_trabajadores');
    }
};
