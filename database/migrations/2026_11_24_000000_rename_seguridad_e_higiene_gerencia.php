<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('gerencias')
            ->where('nombre', 'Seguridad e Higiene')
            ->update(['nombre' => 'Seguridad']);
    }

    public function down(): void
    {
        DB::table('gerencias')
            ->where('nombre', 'Seguridad')
            ->update(['nombre' => 'Seguridad e Higiene']);
    }
};
