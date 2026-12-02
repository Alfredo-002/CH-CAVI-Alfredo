<?php

namespace Database\Seeders;

use App\Models\Gerencia;
use Illuminate\Database\Seeder;

class GerenciaSeeder extends Seeder
{
    public function run(): void
    {
        Gerencia::query()
            ->where('nombre', 'Seguridad e Higiene')
            ->update(['nombre' => 'Seguridad']);

        Gerencia::query()->firstOrCreate([
            'nombre' => 'Seguridad',
        ]);

        Gerencia::query()->firstOrCreate([
            'nombre' => 'Nóminas',
        ]);

        Gerencia::query()->firstOrCreate([
            'nombre' => 'Laboratorio',
        ]);

        Gerencia::query()->firstOrCreate([
            'nombre' => 'CH/Vacaciones',
        ]);
    }
}
