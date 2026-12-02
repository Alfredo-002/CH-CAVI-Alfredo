<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicate = DB::table('vacaciones')
            ->select('folio')
            ->groupBy('folio')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate !== null) {
            throw new RuntimeException(
                "No se puede hacer único vacaciones.folio: ya existen duplicados para '{$duplicate->folio}'."
            );
        }

        Schema::table('vacaciones', function (Blueprint $table): void {
            $table->unique('folio');
        });
    }

    public function down(): void
    {
        Schema::table('vacaciones', function (Blueprint $table): void {
            $table->dropUnique('vacaciones_folio_unique');
        });
    }
};
