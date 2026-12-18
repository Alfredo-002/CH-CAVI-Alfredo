<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::create('contratos_nullable', function (Blueprint $table) {
                $table->id();
                $table->foreignId('trabajador_id')->constrained('trabajadors');
                $table->string('tipo', 50);
                $table->date('fecha_inicio');
                $table->date('fecha_termino')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
            DB::statement('INSERT INTO contratos_nullable (id, trabajador_id, tipo, fecha_inicio, fecha_termino, created_at, updated_at, deleted_at)
                SELECT id, trabajador_id, tipo, fecha_inicio, fecha_termino, created_at, updated_at, deleted_at FROM contratos');
            Schema::drop('contratos');
            Schema::rename('contratos_nullable', 'contratos');
            return;
        }

        DB::statement('ALTER TABLE contratos MODIFY fecha_termino DATE NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::table('contratos')->whereNull('fecha_termino')->update(['fecha_termino' => DB::raw('CURRENT_DATE')]);
        DB::statement('ALTER TABLE contratos MODIFY fecha_termino DATE NOT NULL');
    }
};
