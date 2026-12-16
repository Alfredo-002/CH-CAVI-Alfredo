<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalogo_cursos', function (Blueprint $table): void {
            $table->id();
            $table->string('seccion', 80);
            $table->string('tipo', 80)->nullable();
            $table->string('instructor', 255);
            $table->text('tema');
            $table->timestamps();
        });

        Schema::table('cursos', function (Blueprint $table): void {
            $table->foreignId('curso_catalogo_id')
                ->nullable()
                ->constrained('catalogo_cursos')
                ->nullOnDelete();
            $table->string('seccion', 80)->nullable();
            $table->string('tipo', 50)->nullable()->change();
        });

        DB::table('cursos')
            ->whereIn('tipo', [
                'Inicial',
                'Competencia Laboral',
                'Materia de Seguridad y Medioambiente',
                'Materia de Salud',
                'Habilidades Complementarias',
                'Psicología Laboral',
            ])
            ->update(['seccion' => 'Capacitación y Adiestramiento']);
    }

    public function down(): void
    {
        DB::table('cursos')->whereNull('tipo')->update(['tipo' => '']);

        Schema::table('cursos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('curso_catalogo_id');
            $table->dropColumn('seccion');
            $table->string('tipo', 50)->nullable(false)->change();
        });

        Schema::dropIfExists('catalogo_cursos');
    }
};
