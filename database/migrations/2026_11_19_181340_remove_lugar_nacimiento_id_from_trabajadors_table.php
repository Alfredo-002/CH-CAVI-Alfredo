<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trabajadors', function (Blueprint $table) {
            $table->dropForeign(['lugar_nacimiento_id']);
            $table->dropColumn('lugar_nacimiento_id');
        });
    }

    public function down(): void
    {
        Schema::table('trabajadors', function (Blueprint $table) {
            $table->foreignId('lugar_nacimiento_id')
                ->nullable()
                ->constrained('lugar_nacimientos');
        });
    }
};