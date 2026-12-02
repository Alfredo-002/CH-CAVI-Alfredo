<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Trabajador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HistorialTrabajadorVigenciaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_laboral_status_distinguishes_active_upcoming_expired_and_inactive_records(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 13:00:00'));

        $cases = [
            [
                'fecha_inicio' => '2026-11-24',
                'fecha_fin' => '2027-05-24',
                'activo' => true,
                'state' => 'Activo',
                'vigente' => true,
                'vencido' => false,
            ],
            [
                'fecha_inicio' => '2026-11-01',
                'fecha_fin' => '2026-11-23',
                'activo' => true,
                'state' => 'Vencido',
                'vigente' => false,
                'vencido' => true,
            ],
            [
                'fecha_inicio' => '2026-12-01',
                'fecha_fin' => '2027-05-24',
                'activo' => true,
                'state' => 'Próximo',
                'vigente' => false,
                'vencido' => false,
            ],
            [
                'fecha_inicio' => '2026-11-01',
                'fecha_fin' => null,
                'activo' => true,
                'state' => 'Activo',
                'vigente' => true,
                'vencido' => false,
            ],
            [
                'fecha_inicio' => '2026-11-01',
                'fecha_fin' => '2027-05-24',
                'activo' => false,
                'state' => 'Inactivo',
                'vigente' => false,
                'vencido' => false,
            ],
            [
                'fecha_inicio' => '2026-11-01',
                'fecha_fin' => '2026-11-24',
                'activo' => true,
                'state' => 'Activo',
                'vigente' => true,
                'vencido' => false,
            ],
        ];

        foreach ($cases as $case) {
            $history = new HistorialTrabajador([
                'fecha_inicio' => $case['fecha_inicio'],
                'fecha_fin' => $case['fecha_fin'],
                'activo' => $case['activo'],
            ]);

            $this->assertSame($case['state'], $history->estadoVigencia());
            $this->assertSame($case['state'], $history->estado_vigencia);
            $this->assertSame($case['vigente'], $history->estaVigente());
            $this->assertSame($case['vencido'], $history->estaVencido());
        }
    }

    public function test_reusable_scopes_match_the_calculated_status_without_changing_stored_flags(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 13:00:00'));

        $worker = Trabajador::factory()->create();
        $history = [
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Operaciones'])->id,
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas'])->id,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-001',
            'correo_laboral' => null,
        ];

        $vigente = $worker->historialLaboral()->create($history + [
            'fecha_inicio' => '2026-11-24',
            'fecha_fin' => '2026-11-24',
            'activo' => true,
        ]);
        $vencido = $worker->historialLaboral()->create($history + [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-23',
            'activo' => true,
        ]);
        $proximo = $worker->historialLaboral()->create($history + [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2027-05-24',
            'activo' => true,
        ]);
        $inactivo = $worker->historialLaboral()->create($history + [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => null,
            'activo' => false,
        ]);

        $this->assertSame(
            [$vigente->id],
            HistorialTrabajador::query()->vigente()->pluck('id')->all(),
        );
        $this->assertSame(
            [$vencido->id],
            HistorialTrabajador::query()->vencido()->pluck('id')->all(),
        );
        $this->assertSame(
            [$proximo->id],
            HistorialTrabajador::query()->proximo()->pluck('id')->all(),
        );
        $this->assertSame(
            [$inactivo->id],
            HistorialTrabajador::query()->inactivo()->pluck('id')->all(),
        );
        $this->assertTrue($vigente->fresh()->activo);
        $this->assertTrue($vencido->fresh()->activo);
        $this->assertTrue($proximo->fresh()->activo);
        $this->assertFalse($inactivo->fresh()->activo);
    }
}
