<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'razon_social' => 'Cavi de Sombrerete S.A. de C.V.',
                'rfc' => 'CSO020520748',
                'dom_fiscal' => 'Calle Benemérito de las Américas No. 137, Col. López Mateos, Sombrerete, Zac.',
            ],
            [
                'razon_social' => 'Montajes y Estructuras de Zacatecas S.A. de C.V.',
                'rfc' => 'MEZ050520JD8',
                'dom_fiscal' => 'Calle Benemérito de las Américas No. 137, Col. López Mateos, Sombrerete, Zac.',
            ],
            [
                'razon_social' => 'Concretos Cavi S.A. de C.V.',
                'rfc' => 'CCA1402191X8',
                'dom_fiscal' => 'Calle Benemérito de las Américas No. 137, Col. López Mateos, Sombrerete, Zac.',
            ],
        ] as $empresa) {
            Empresa::query()->updateOrCreate(
                ['rfc' => $empresa['rfc']],
                $empresa,
            );
        }
    }
}
