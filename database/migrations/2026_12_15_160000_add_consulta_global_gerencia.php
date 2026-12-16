<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('gerencias')->insertOrIgnore([
            'nombre' => 'Consulta Global',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $gerencia = DB::table('gerencias')
            ->where('nombre', 'Consulta Global')
            ->first();

        if ($gerencia === null) {
            return;
        }

        $hasUsers = DB::table('users')
            ->where('gerencia_id', $gerencia->id)
            ->exists();

        if (! $hasUsers) {
            DB::table('gerencias')->where('id', $gerencia->id)->delete();
        }
    }
};
