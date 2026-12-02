<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\IncapacidadStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class IncapacidadesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_current_incapacity_changes_only_availability_and_end_date_is_inclusive(): void
    {
        $worker = $this->workerWithActiveHistory();
        $history = $worker->historialLaboral()->firstOrFail();
        $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDays(3)->toDateString(),
            'fecha_termino' => today()->toDateString(),
        ]);

        $this->assertSame('Incapacitado', $worker->disponibilidadLaboral());
        $this->assertSame('Vigente', $worker->incapacidades()->sole()->estado_calculado);
        $this->assertSame((int) today()->subDays(3)->diffInDays(today()) + 1, $worker->incapacidades()->sole()->duracion_dias);
        $this->assertTrue($history->fresh()->activo);
    }

    public function test_finalized_incapacity_no_longer_affects_availability_and_is_retained(): void
    {
        $worker = $this->workerWithActiveHistory();
        $incapacity = $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDays(10)->toDateString(),
            'fecha_termino' => today()->subDay()->toDateString(),
        ]);

        $this->assertSame('Disponible', $worker->disponibilidadLaboral());
        $this->assertSame('Finalizada', $incapacity->estado_calculado);
        $this->assertSame(1, Incapacidad::query()->finalizada()->count());
    }

    public function test_legacy_future_incapacity_is_not_classified_or_included_in_statistics(): void
    {
        $worker = $this->workerWithActiveHistory();
        $incapacity = $worker->incapacidades()->create([
            'tipo' => 'Registro anterior',
            'fecha_inicio' => today()->addDay()->toDateString(),
            'fecha_termino' => today()->addDays(3)->toDateString(),
        ]);

        $this->assertNull($incapacity->estado_calculado);
        $this->assertSame(0, Incapacidad::query()->clasificable()->count());
        $this->assertSame(0, IncapacidadStatistics::ultimosDoceMeses()['incapacidades']);
        $this->assertSame('Disponible', $worker->disponibilidadLaboral());
    }

    public function test_future_employment_start_and_termination_have_the_expected_availability_priority(): void
    {
        $upcomingWorker = $this->workerWithActiveHistory([], [
            'fecha_inicio' => today()->addDay()->toDateString(),
        ]);
        $terminatedWorker = $this->workerWithActiveHistory([], [
            'activo' => false,
        ]);
        $terminatedWorker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDay()->toDateString(),
        ]);
        $rehiredWorker = $this->workerWithActiveHistory([], [
            'fecha_inicio' => today()->subYear()->toDateString(),
            'fecha_fin' => today()->subMonth()->toDateString(),
            'activo' => false,
        ]);
        $rehiredWorker->historialLaboral()->create(array_merge(
            $rehiredWorker->historialLaboral()->firstOrFail()->only([
                'departamento_id',
                'obra_id',
                'puesto_id',
                'gerencia_id',
                'salario_base',
                'salario_diario',
                'registro_patronal',
                'correo_laboral',
            ]),
            [
                'fecha_inicio' => today()->addDay()->toDateString(),
                'fecha_fin' => null,
                'activo' => true,
            ],
        ));

        $this->assertSame('Próximo inicio laboral', $upcomingWorker->disponibilidadLaboral());
        $this->assertSame('No disponible', $terminatedWorker->disponibilidadLaboral());
        $this->assertSame('Próximo inicio laboral', $rehiredWorker->disponibilidadLaboral());
    }

    public function test_recent_statistics_clip_days_to_period_and_union_overlapping_periods_per_worker(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 12:00:00'));
        $firstWorker = $this->worker();
        $firstWorker->incapacidades()->create([
            'tipo' => 'Tipo A',
            'fecha_inicio' => '2025-11-30',
            'fecha_termino' => '2025-12-05',
        ]);
        $firstWorker->incapacidades()->create([
            'tipo' => 'Tipo B',
            'fecha_inicio' => '2025-12-04',
            'fecha_termino' => '2025-12-08',
        ]);

        $secondWorker = $this->worker();
        $secondWorker->incapacidades()->create([
            'tipo' => 'Tipo C',
            'fecha_inicio' => '2025-12-01',
            'fecha_termino' => '2025-12-03',
        ]);

        $statistics = IncapacidadStatistics::ultimosDoceMeses();

        $this->assertSame(3, $statistics['incapacidades']);
        $this->assertSame(9, $statistics['dias']);
        $this->assertSame(2, $statistics['trabajadores']);
    }

    public function test_incapacity_api_rejects_future_starts_and_reversed_dates_without_duplicate_records(): void
    {
        $worker = $this->worker();
        $user = $this->policyUser([
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => true, 'create' => true],
        ], User::TIPO_ADMINISTRADOR);

        $payload = [
            'trabajador_id' => $worker->id,
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->addDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ];
        $this->actingAs($user)->postJson('/api/incapacidades', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fecha_inicio');

        $payload['fecha_inicio'] = today()->toDateString();
        $payload['fecha_termino'] = today()->subDay()->toDateString();
        $this->actingAs($user)->postJson('/api/incapacidades', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fecha_termino');
        $this->assertDatabaseCount('incapacidades', 0);

        $payload['fecha_termino'] = today()->addDays(2)->toDateString();
        $this->actingAs($user)->postJson('/api/incapacidades', $payload)->assertCreated();
        $this->actingAs($user)->getJson('/api/incapacidades')->assertOk()->assertJsonCount(1);
        $this->assertDatabaseCount('incapacidades', 1);
    }

    public function test_incapacity_updates_reject_future_starts_and_view_permission_cannot_mutate_records(): void
    {
        $worker = $this->worker();
        $incapacity = $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ]);
        $manager = $this->policyUser([
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => true, 'update' => true],
        ], User::TIPO_ADMINISTRADOR);

        $this->actingAs($manager)->patchJson("/api/incapacidades/{$incapacity->id}", [
            'fecha_inicio' => today()->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('fecha_inicio');

        $this->actingAs($manager)->patchJson("/api/incapacidades/{$incapacity->id}", [
            'fecha_termino' => today()->subDays(2)->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('fecha_termino');

        $viewer = $this->policyUser([
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => true],
        ]);
        $this->actingAs($viewer)->patchJson("/api/incapacidades/{$incapacity->id}", [
            'tipo' => 'No autorizado',
        ])->assertForbidden();
        $this->deleteJson("/api/incapacidades/{$incapacity->id}")->assertForbidden();
        $this->assertSame('Enfermedad general', $incapacity->fresh()->tipo);
        $this->assertDatabaseHas('incapacidades', [
            'id' => $incapacity->id,
            'deleted_at' => null,
        ]);
    }

    public function test_incapacity_policy_does_not_replace_worker_policy(): void
    {
        $worker = $this->worker();
        $user = $this->policyUser([
            'trabajadores' => ['view' => false],
            'incapacidades' => ['view' => true, 'create' => true],
        ], User::TIPO_ADMINISTRADOR);
        $payload = [
            'trabajador_id' => $worker->id,
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->toDateString(),
            'fecha_termino' => today()->addDay()->toDateString(),
        ];

        $this->actingAs($user)->getJson('/api/incapacidades')->assertForbidden();
        $this->actingAs($user)->postJson('/api/incapacidades', $payload)->assertForbidden();
        $this->assertDatabaseCount('incapacidades', 0);
    }

    public function test_global_expediente_shows_authorized_incapacities_and_hides_them_without_policy(): void
    {
        $worker = $this->workerWithActiveHistory();
        $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDays(5)->toDateString(),
            'fecha_termino' => today()->subDay()->toDateString(),
        ]);
        $authorized = $this->policyUser([
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => true],
        ]);

        Livewire::actingAs($authorized)->test(\App\Livewire\Trabajadores\Expediente::class, ['trabajador' => $worker])
            ->assertSee('Incapacidades')
            ->call('selectSection', 'incapacidades')
            ->assertSee('Enfermedad general')
            ->assertSee('Finalizada')
            ->assertSee('Resumen de los últimos 12 meses');

        $unauthorized = $this->policyUser([
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => false],
        ]);
        Livewire::actingAs($unauthorized)->test(\App\Livewire\Trabajadores\Expediente::class, ['trabajador' => $worker])
            ->assertDontSee('Incapacidades')
            ->call('selectSection', 'incapacidades')
            ->assertForbidden();
    }

    private function worker(array $attributes = []): Trabajador
    {
        return Trabajador::factory()->create($attributes);
    }

    private function workerWithActiveHistory(array $workerAttributes = [], array $historyAttributes = []): Trabajador
    {
        $worker = $this->worker($workerAttributes);
        $worker->historialLaboral()->create(array_merge([
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Operaciones'])->id,
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Nóminas'])->id,
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-001',
            'activo' => true,
            'correo_laboral' => null,
        ], $historyAttributes));

        return $worker;
    }

    private function policyUser(array $permissions, string $role = User::TIPO_CONSULTA): User
    {
        $user = User::factory()->create([
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Nóminas'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate(['nombre' => $role])->id,
        ]);

        foreach ($permissions as $module => $actions) {
            foreach ($actions as $action => $allowed) {
                $user->permissions()->create([
                    'module' => $module,
                    'action' => $action,
                    'allowed' => $allowed,
                ]);
            }
        }

        return $user;
    }
}
