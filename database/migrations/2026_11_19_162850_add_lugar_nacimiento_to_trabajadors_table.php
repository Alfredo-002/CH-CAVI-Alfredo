<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trabajadors', function (Blueprint $table) {
            $table->string('lugar_nacimiento', 150)
                ->nullable()
                ->after('fecha_nacimiento');
        });
    }

    public function down(): void
    {
        Schema::table('trabajadors', function (Blueprint $table) {
            $table->dropColumn('lugar_nacimiento');
        });
    }
};