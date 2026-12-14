<?php

namespace Tests\Feature;

use App\Livewire\Psicologia\Inicio as PsicologiaInicio;
use App\Livewire\Trabajadores\Expediente;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Psicologia;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PsicologiaTrabajadorExpedienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_psychology_dashboard_uses_real_metrics_and_lists_unique_pending_workers_and_recent_evaluations(): void
    {
        $user = $this->psychologyUser([
            'psicologias' => ['view' => true],
        ]);
        $evaluatedWorker = Trabajador::factory()->create([
            'nt' => 'PSI-DASH-001',
            'nombre' => 'Evaluada del Panel',
        ]);
        $pendingWorker = Trabajador::factory()->create([
            'nt' => 'PSI-DASH-002',
            'nombre' => 'Pendiente del Panel',
        ]);

        $this->createPsychologyHistory(
            $pendingWorker,
            today()->subMonths(5)->toDateString(),
            today()->subMonths(3)->toDateString(),
            'Puesto anterior'
        );
        $currentStart = today()->subMonths(2)->toDateString();
        $this->createPsychologyHistory(
            $pendingWorker,
            $currentStart,
            null,
            'Puesto psicológico actual'
        );

        Psicologia::query()->create([
            'trabajador_id' => $evaluatedWorker->id,
            'inteligencia' => 'Resultado reservado',
            'niveles_da' => 'Adecuado',
            'personalidad' => 'Estable',
            'competencias' => 'Colaboración',
            'niveles_dan' => 'no',
            'comportamiento' => 'Adecuado',
            'fecha_eval' => now()->startOfMonth()->subDay()->toDateString(),
        ]);
        Psicologia::query()->create([
            'trabajador_id' => $evaluatedWorker->id,
            'inteligencia' => 'Otro resultado reservado',
            'niveles_da' => 'Adecuado',
            'personalidad' => 'Estable',
            'competencias' => 'Colaboración',
            'niveles_dan' => 'no',
            'comportamiento' => 'Adecuado',
            'fecha_eval' => now()->startOfMonth()->addDay()->toDateString(),
        ]);

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->assertSet('section', 'inicio')
            ->assertViewHas('trabajadoresRegistrados', 2)
            ->assertViewHas('evaluacionesRealizadas', 2)
            ->assertViewHas('evaluacionesDelMes', 1)
            ->assertViewHas('trabajadoresSinEvaluacion', 1)
            ->assertViewHas('trabajadoresPendientes', function ($workers) use ($pendingWorker): bool {
                return $workers->count() === 1
                    && $workers->sole()->is($pendingWorker);
            })
            ->assertSee('Evaluaciones psicológicas recientes')
            ->assertSee('PSI-DASH-001')
            ->assertSee(now()->startOfMonth()->addDay()->format('d/m/Y'))
            ->assertSee('PSI-DASH-002')
            ->assertDontSee('Puesto psicológico actual')
            ->assertDontSee('Resultado reservado')
            ->assertDontSee('Otro resultado reservado')
            ->assertSee('Ver trabajadores')
            ->assertSee('Gestionar evaluaciones')
            ->assertSee(route('trabajadores.expediente', [
                'trabajador' => $evaluatedWorker,
                'origen' => 'psicologia',
            ]), false)
            ->call('openSection', 'expedientes')
            ->assertSee('Pendiente del Panel')
            ->call('openEvaluations', $pendingWorker->id)
            ->assertSet('section', 'evaluacion-trabajador');

        $this->assertSame(2, Psicologia::query()->count());
    }

    public function test_psychology_dashboard_hides_current_labor_details_without_history_permission(): void
    {
        $user = $this->psychologyUser([
            'psicologias' => ['view' => true],
        ]);
        $worker = Trabajador::factory()->create([
            'nt' => 'PSI-DASH-PRIVATE',
        ]);
        $this->createPsychologyHistory(
            $worker,
            today()->subMonth()->toDateString(),
            null,
            'Puesto no autorizado'
        );

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->assertSee('PSI-DASH-PRIVATE')
            ->assertDontSee('Puesto no autorizado')
            ->assertDontSee(today()->subMonth()->format('d/m/Y'));
    }

    public function test_worker_directory_shows_availability_without_medical_details_or_incapacity_permission(): void
    {
        $user = $this->psychologyUser(['psicologias' => ['view' => true]]);
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-PSICO-INCAP-01',
            'nombre' => 'Trabajador Psicología',
        ]);
        HistorialTrabajador::query()->create([
            'trabajador_id' => $worker->id,
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Psico Operaciones'])->id,
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Psico Obra'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Psico Puesto'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Psicología'])->id,
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-PSICO-001',
            'activo' => true,
        ]);
        $worker->incapacidades()->create([
            'tipo' => 'Diagnóstico psicológico restringido',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ]);
        $this->assertFalse($user->can('viewAny', Incapacidad::class));

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee($worker->nt)
            ->assertSee('Incapacitado')
            ->assertDontSee('Diagnóstico psicológico restringido');
    }

    public function test_psicologia_can_open_global_expediente_and_read_its_authorized_section(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => false, 'update' => true],
            'psicologias' => ['view' => true],
        ]);
        $worker = Trabajador::factory()->create([
            'nombre' => 'Persona Psicología',
            'curp' => 'ABCD920101HCHRRR01',
        ]);
        Psicologia::query()->create([
            'trabajador_id' => $worker->id,
            'inteligencia' => 'Promedio',
            'niveles_da' => 'Adecuado',
            'personalidad' => 'Estable',
            'competencias' => 'Colaboración',
            'niveles_dan' => 'no',
            'comportamiento' => 'Adecuado',
            'fecha_eval' => '2026-11-24',
        ]);

        $this->assertTrue($user->can('view', $worker));
        $this->assertFalse($user->can('update', $worker));
        $this->assertFalse($user->can('viewAny', \App\Models\HistorialTrabajador::class));

        Livewire::actingAs($user)
            ->test(PsicologiaInicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('Persona Psicología')
            ->assertSee(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'origen' => 'psicologia',
            ]), false)
            ->assertSee('Gestionar evaluaciones');

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'origen' => 'psicologia',
            ]))
            ->assertOk()
            ->assertSee('Regresar a Psicología')
            ->assertDontSee('Editar información');

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $worker])
            ->assertSee('Evaluaciones psicológicas')
            ->assertDontSee('Historial laboral')
            ->call('selectSection', 'evaluaciones-psicologicas')
            ->assertSee('24/11/2026')
            ->assertDontSee('Editar información');
    }

    public function test_psicologia_without_view_permission_remains_forbidden(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => false],
            'psicologias' => ['view' => false],
        ]);
        $worker = Trabajador::factory()->create();

        $this->assertFalse($user->can('view', $worker));
        $this->actingAs($user)->get('/psicologia')->assertForbidden();
        $this->actingAs($user)
            ->get(route('trabajadores.expediente', $worker))
            ->assertForbidden();
    }

    public function test_psychology_navigation_returns_to_dashboard_and_separates_worker_expediente_from_evaluations(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => false, 'update' => true],
            'psicologias' => ['view' => true],
        ]);
        $worker = Trabajador::factory()->create([
            'nt' => 'PSI-NAV-001',
            'nombre' => 'María Evaluada',
            'curp' => 'ABCD920101HCHRRR01',
        ]);
        Psicologia::query()->create([
            'trabajador_id' => $worker->id,
            'inteligencia' => 'Promedio',
            'niveles_da' => 'Adecuado',
            'personalidad' => 'Estable',
            'competencias' => 'Colaboración',
            'niveles_dan' => 'no',
            'comportamiento' => 'Adecuado',
            'fecha_eval' => '2026-11-24',
        ]);

        $this->assertTrue($user->can('view', $worker));
        $this->assertFalse($user->can('update', $worker));

        $component = Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->assertSet('section', 'inicio')
            ->assertSee('Psicología Laboral')
            ->call('openSection', 'expedientes')
            ->assertSet('section', 'expedientes')
            ->assertSee('María Evaluada')
            ->assertSee(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'origen' => 'psicologia',
            ]), false)
            ->assertSee('wire:click="openEvaluations('.$worker->id.')"', false)
            ->assertSee('Gestionar evaluaciones')
            ->call('openEvaluations', $worker->id)
            ->assertSet('section', 'evaluacion-trabajador')
            ->assertSet('trabajadorSeleccionadoId', $worker->id)
            ->assertSee('María Evaluada')
            ->assertSee('PSI-NAV-001')
            ->assertSee('Promedio')
            ->assertDontSee('Nueva evaluación psicológica');

        $component
            ->set('evaluacionId', Psicologia::query()->where('trabajador_id', $worker->id)->value('id'))
            ->set('inteligencia', 'Temporal')
            ->set('search', 'María')
            ->call('openSection', 'inicio')
            ->assertSet('section', 'inicio')
            ->assertSet('trabajadorSeleccionadoId', null)
            ->assertSet('evaluacionId', null)
            ->assertSet('inteligencia', '')
            ->assertSet('search', 'María')
            ->assertSee('Psicología Laboral')
            ->assertDontSee('Evaluaciones psicológicas · María Evaluada');

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'expedientes')
            ->call('openEvaluations', $worker->id)
            ->call('saveEvaluacion')
            ->assertForbidden();

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'expedientes')
            ->call('openEvaluations', $worker->id)
            ->call('editEvaluacion', Psicologia::query()->where('trabajador_id', $worker->id)->value('id'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'origen' => 'psicologia',
            ]))
            ->assertOk()
            ->assertSee('Capital Humano · expediente global');
    }

    public function test_authorized_psychology_admin_can_create_and_edit_evaluation_without_worker_edit_permission(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => true],
            'psicologias' => ['view' => true, 'create' => true, 'update' => true],
        ], User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create([
            'nombre' => 'Administradora Psicología',
            'curp' => 'ABCD920101HCHRRR01',
        ]);

        $this->createPsychologyHistory($worker, today()->subMonth()->toDateString(), null, 'Psicóloga');

        $this->assertTrue($user->can('view', $worker));
        $this->assertFalse($user->can('update', $worker));

        $component = Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'expedientes')
            ->call('openEvaluations', $worker->id)
            ->assertSet('section', 'evaluacion-trabajador')
            ->assertSet('trabajadorSeleccionadoId', $worker->id)
            ->assertSee('Nueva evaluación psicológica');

        $component
            ->set('inteligencia', 'Promedio')
            ->set('niveles_da', 'Adecuado')
            ->set('personalidad', 'Estable')
            ->set('competencias', 'Colaboración')
            ->set('niveles_dan', 'no')
            ->set('comportamiento', 'Adecuado')
            ->set('fecha_eval', '2026-11-25')
            ->call('saveEvaluacion')
            ->assertHasNoErrors()
            ->assertSee('Promedio');

        $evaluation = Psicologia::query()->sole();
        $component
            ->call('editEvaluacion', $evaluation->id)
            ->assertSet('evaluacionId', $evaluation->id)
            ->set('personalidad', 'Actualizada')
            ->call('updateEvaluacion')
            ->assertHasNoErrors()
            ->assertSee('Actualizada');

        $this->assertSame('Actualizada', $evaluation->fresh()->personalidad);
        $this->assertSame(1, Trabajador::query()->count());
    }

    public function test_expediente_lists_psychological_evaluations_and_shows_all_fields_in_the_complete_detail(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => true],
            'psicologias' => ['view' => true],
        ]);
        $worker = Trabajador::factory()->create([
            'nt' => 'PSI-DETAIL-001',
            'nombre' => 'Evaluación Completa',
        ]);
        $evaluation = Psicologia::query()->create([
            'trabajador_id' => $worker->id,
            'inteligencia' => 'Resultado de inteligencia completo',
            'niveles_da' => 'Nivel DA completo',
            'personalidad' => '',
            'competencias' => 'Competencias completas',
            'niveles_dan' => 'si',
            'comportamiento' => 'Comportamiento registrado',
            'fecha_eval' => '2026-11-24',
            'created_at' => '2026-11-25 09:30:45',
            'updated_at' => '2026-11-26 10:31:46',
        ]);

        $this->assertSame(1, Psicologia::query()->count());

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'evaluaciones-psicologicas')
            ->assertSee('Evaluaciones psicológicas')
            ->assertSee('24/11/2026')
            ->assertSee('Ver evaluación completa')
            ->assertDontSee('Resultado de inteligencia completo')
            ->call('openPsychologicalEvaluation', $evaluation->id)
            ->assertSee('Detalle de evaluación psicológica')
            ->assertSee('ID de evaluación')
            ->assertSee((string) $evaluation->id)
            ->assertSee('ID del trabajador')
            ->assertSee((string) $worker->id)
            ->assertSee('Fecha de evaluación')
            ->assertSee('24/11/2026')
            ->assertSee('Fecha de registro')
            ->assertSee($evaluation->created_at->format('d/m/Y H:i:s'))
            ->assertSee('Última actualización')
            ->assertSee($evaluation->updated_at->format('d/m/Y H:i:s'))
            ->assertSee('Inteligencia')
            ->assertSee('Resultado de inteligencia completo')
            ->assertSee('Niveles DA')
            ->assertSee('Nivel DA completo')
            ->assertSee('Personalidad')
            ->assertSee('Competencias')
            ->assertSee('Competencias completas')
            ->assertSee('Niveles DAN')
            ->assertSee('Sí')
            ->assertSee('Comportamiento')
            ->assertSee('Comportamiento registrado')
            ->assertSee('—')
            ->call('closePsychologicalEvaluation')
            ->assertDontSee('Detalle de evaluación psicológica');

        $this->assertSame(1, Psicologia::query()->count());
    }

    public function test_expediente_denies_psychological_details_without_psychology_view_permission(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => true],
            'psicologias' => ['view' => false],
        ]);
        $worker = Trabajador::factory()->create();
        Psicologia::query()->create([
            'trabajador_id' => $worker->id,
            'inteligencia' => 'Resultado psicológico confidencial',
            'niveles_da' => 'Nivel DA',
            'personalidad' => 'Personalidad',
            'competencias' => 'Competencias',
            'niveles_dan' => 'no',
            'comportamiento' => 'Comportamiento',
            'fecha_eval' => '2026-11-24',
        ]);

        $component = Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $worker])
            ->assertDontSee('Resultado psicológico confidencial');

        $component->call('selectSection', 'evaluaciones-psicologicas')
            ->assertForbidden();

        $this->assertSame(1, Psicologia::query()->count());
    }

    public function test_livewire_psychology_creation_and_edit_accept_two_hundred_characters_and_reject_longer_values(): void
    {
        $user = $this->psychologyUser([
            'psicologias' => ['view' => true, 'create' => true, 'update' => true],
        ], User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();
        $this->createPsychologyHistory($worker, today()->subMonth()->toDateString(), null, 'Técnico Laboral');
        $descriptiveFields = [
            'inteligencia',
            'niveles_da',
            'personalidad',
            'competencias',
        ];
        $component = Livewire::actingAs($user)
            ->test(PsicologiaInicio::class)
            ->call('openSection', 'expedientes')
            ->call('openEvaluations', $worker->id);

        foreach ($descriptiveFields as $field) {
            $component->set($field, str_repeat('a', 200));
        }

        $component
            ->set('niveles_dan', 'no')
            ->set('comportamiento', 'Adecuado')
            ->set('fecha_eval', '2026-11-25')
            ->call('saveEvaluacion')
            ->assertHasNoErrors();

        $evaluation = Psicologia::query()->sole();
        foreach ($descriptiveFields as $field) {
            $this->assertSame(200, mb_strlen($evaluation->{$field}));
        }

        $component->call('editEvaluacion', $evaluation->id);
        foreach ($descriptiveFields as $field) {
            $component->set($field, str_repeat('b', 200));
        }
        $component->call('updateEvaluacion')->assertHasNoErrors();

        foreach ($descriptiveFields as $field) {
            $component
                ->call('editEvaluacion', $evaluation->id)
                ->set($field, str_repeat('c', 201))
                ->call('updateEvaluacion')
                ->assertHasErrors($field);
        }

        $this->assertSame(1, Psicologia::query()->count());
        foreach ($descriptiveFields as $field) {
            $this->assertSame(200, mb_strlen($evaluation->fresh()->{$field}));
        }
    }

    public function test_psychology_api_requests_accept_two_hundred_characters_and_reject_longer_values(): void
    {
        $user = $this->psychologyUser([
            'psicologias' => ['view' => true, 'create' => true, 'update' => true],
        ], User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();
        $descriptiveFields = [
            'inteligencia',
            'niveles_da',
            'personalidad',
            'competencias',
        ];
        $payload = [
            'trabajador_id' => $worker->id,
            'inteligencia' => 'Promedio',
            'niveles_da' => 'Medio',
            'personalidad' => 'Estable',
            'competencias' => 'Trabajo en equipo',
            'niveles_dan' => 'no',
            'comportamiento' => 'Adecuado',
            'fecha_eval' => '2026-11-25',
        ];
        $this->actingAs($user);

        foreach ($descriptiveFields as $field) {
            $this->postJson('/api/psicologias', array_merge($payload, [
                $field => str_repeat('a', 201),
            ]))->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }
        $this->assertSame(0, Psicologia::query()->count());

        foreach ($descriptiveFields as $field) {
            $payload[$field] = str_repeat('b', 200);
        }
        $response = $this->postJson('/api/psicologias', $payload)
            ->assertCreated();
        $evaluationId = $response->json('id');

        foreach ($descriptiveFields as $field) {
            $this->patchJson('/api/psicologias/'.$evaluationId, [
                $field => str_repeat('c', 201),
            ])->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);

            $this->patchJson('/api/psicologias/'.$evaluationId, [
                $field => str_repeat('d', 200),
            ])->assertOk();
        }

        $this->assertSame(1, Psicologia::query()->count());
        foreach ($descriptiveFields as $field) {
            $this->assertSame(200, mb_strlen(Psicologia::query()->sole()->{$field}));
        }
    }

    public function test_expediente_back_navigation_rejects_unknown_origins(): void
    {
        $user = $this->psychologyUser([
            'trabajadores' => ['view' => false],
            'psicologias' => ['view' => true],
        ]);
        $worker = Trabajador::factory()->create();

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'origen' => 'https://example.test/externo',
            ]))
            ->assertOk()
            ->assertSee(route('trabajadores.index'), false)
            ->assertDontSee('example.test/externo');
    }

    private function psychologyUser(array $permissions, string $roleName = User::TIPO_CONSULTA): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Psicología']);
        $role = TipoUsuarioCh::query()->firstOrCreate(['nombre' => $roleName]);
        $user = User::factory()->create([
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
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

    private function createPsychologyHistory(
        Trabajador $worker,
        string $startDate,
        ?string $endDate,
        string $positionName
    ): HistorialTrabajador {
        return HistorialTrabajador::query()->create([
            'trabajador_id' => $worker->id,
            'departamento_id' => Departamento::query()->firstOrCreate([
                'nombre' => 'Departamento Psicología Panel',
            ])->id,
            'obra_id' => Obra::query()->firstOrCreate([
                'nombre' => 'Obra Psicología Panel',
            ])->id,
            'puesto_id' => Puesto::query()->firstOrCreate([
                'nombre' => $positionName,
            ])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate([
                'nombre' => 'Psicología',
            ])->id,
            'fecha_inicio' => $startDate,
            'fecha_fin' => $endDate,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-PSICO-PANEL',
            'activo' => true,
        ]);
    }
}
