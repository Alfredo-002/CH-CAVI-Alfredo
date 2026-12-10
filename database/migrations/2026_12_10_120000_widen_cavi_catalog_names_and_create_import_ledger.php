<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CATALOG_TABLES = [
        'puestos',
        'obras',
        'departamentos',
        'gerencias',
    ];

    public function up(): void
    {
        foreach (self::CATALOG_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('nombre', 255)->change();
            });
        }

        Schema::create('cavi_catalog_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('catalog', 50);
            $table->string('source_file', 100);
            $table->unsignedInteger('position');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->char('entry_hash', 64);
            $table->text('entry_name');
            $table->timestamp('created_at');
            $table->unique(['catalog', 'source_file', 'position'], 'cavi_catalog_source_position_unique');
        });
    }

    public function down(): void
    {
        foreach (self::CATALOG_TABLES as $tableName) {
            $hasLongNames = DB::table($tableName)
                ->pluck('nombre')
                ->contains(fn (?string $name): bool => $name !== null && mb_strlen($name) > 50);

            if ($hasLongNames) {
                throw new RuntimeException(
                    "No se puede reducir {$tableName}.nombre a 50 caracteres: existen valores más largos."
                );
            }
        }

        foreach (self::CATALOG_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('nombre', 50)->change();
            });
        }

        Schema::dropIfExists('cavi_catalog_imports');
    }
};
