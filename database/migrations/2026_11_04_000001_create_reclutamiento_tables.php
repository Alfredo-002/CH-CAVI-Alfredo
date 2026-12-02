<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacantes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('puesto_id')
                ->constrained('puestos');

            $table->foreignId('departamento_id')
                ->constrained('departamentos');

            $table->foreignId('gerencia_id')
                ->constrained('gerencias');

            $table->foreignId('obra_id')
                ->constrained('obras');

            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('cantidad_vacantes');
            $table->date('fecha_apertura');
            $table->date('fecha_cierre')->nullable();

            $table->enum('estado', [
                'abierta',
                'cubierta',
                'cancelada',
            ])->default('abierta');

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('candidatos', function (Blueprint $table) {
            $table->id();

            $table->string('nombre', 100);
            $table->string('apellido_paterno', 100);
            $table->string('apellido_materno', 100)->nullable();

            $table->enum('sexo', [
                'hombre',
                'mujer',
            ]);

            $table->string('curp', 18)
                ->nullable()
                ->unique();

            $table->string('rfc', 13)->nullable();
            $table->string('telefono', 20)->nullable();

            $table->string('correo', 150)
                ->nullable()
                ->unique();

            $table->timestamps();
        });

        Schema::create('postulaciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('candidato_id')
                ->constrained('candidatos')
                ->cascadeOnDelete();

            $table->foreignId('vacante_id')
                ->constrained('vacantes')
                ->cascadeOnDelete();

            $table->enum('estado', [
                'recibido',
                'revision',
                'entrevista',
                'seleccionado',
                'rechazado',
            ])->default('recibido');

            $table->dateTime('fecha_postulacion');

            $table->text('observaciones')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'candidato_id',
                'vacante_id',
            ]);
        });

        DB::table('gerencias')->insertOrIgnore([
            'nombre' => 'Reclutamiento',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {

        Schema::dropIfExists('postulaciones');
        Schema::dropIfExists('candidatos');
        Schema::dropIfExists('vacantes');

        $gerencia = DB::table('gerencias')
            ->where('nombre', 'Reclutamiento')
            ->first();

        if ($gerencia === null) {
            return;
        }

        $tieneUsuarios = DB::table('users')
            ->where('gerencia_id', $gerencia->id)
            ->exists();

        $tieneHistorialLaboral = DB::table('historial_trabajadores')
            ->where('gerencia_id', $gerencia->id)
            ->exists();

        if (! $tieneUsuarios && ! $tieneHistorialLaboral) {
            DB::table('gerencias')
                ->where('id', $gerencia->id)
                ->delete();
        }
    }
};