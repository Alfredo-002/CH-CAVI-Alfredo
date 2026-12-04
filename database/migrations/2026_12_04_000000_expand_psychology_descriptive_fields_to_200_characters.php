<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DESCRIPTIVE_FIELDS = [
        'inteligencia',
        'niveles_da',
        'personalidad',
        'competencias',
    ];

    public function up(): void
    {
        Schema::table('psicologias', function (Blueprint $table): void {
            foreach (self::DESCRIPTIVE_FIELDS as $field) {
                $table->string($field, 200)->change();
            }
        });
    }

    public function down(): void
    {
        $lengthFunction = DB::connection()->getDriverName() === 'sqlite'
            ? 'LENGTH'
            : 'CHAR_LENGTH';

        foreach (self::DESCRIPTIVE_FIELDS as $field) {
            if (DB::table('psicologias')->whereRaw(
                $lengthFunction.'('.$field.') > ?',
                [100],
            )->exists()) {
                throw new \RuntimeException(
                    'Cannot reduce psychology fields to 100 characters while longer values exist.'
                );
            }
        }

        Schema::table('psicologias', function (Blueprint $table): void {
            foreach (self::DESCRIPTIVE_FIELDS as $field) {
                $table->string($field, 100)->change();
            }
        });
    }
};
