<?php

namespace Tests\Feature;

use App\Livewire\Vacaciones\Inicio;
use App\Livewire\Trabajadores\Expediente as TrabajadorExpediente;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vacacion;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VacacionesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_cannot_open_vacaciones(): void
    {
        $this->get('/vacaciones')->assertRedirect('/login');
    }

    public function test_panel_requires_the_ch_vacaciones_gerencia(): void
    {
        $this->actingAs($this->user())->get('/vacaciones')->assertOk();
        $this->actingAs($this->user(User::TIPO_ADMINISTRADOR, 'Sistemas'))
            ->get('/vacaciones')
            ->assertForbidden();
    }

    public function test_inicio_redirects_ch_vacaciones_and_keeps_existing_gerencia_redirects(): void
    {
        $paths = [
            'Admin' => '/admin',
            'Sistemas' => '/sistemas',
            'Psicología' => '/psicologia',
            'Reclutamiento' => '/reclutamiento',
            'Seguridad' => '/seguridad',
            'Nóminas' => '/nominas',
            'Laboratorio' => '/laboratorio',
            'CH/Vacaciones' => '/vacaciones',
        ];

        foreach ($paths as $gerencia => $path) {
            $this->actingAs($this->user(User::TIPO_CONSULTA, $gerencia))
                ->get('/inicio')
                ->assertRedirect($path);
        }
    }

    public function test_gerencia_seeder_contains_ch_vacaciones_idempotently(): void
    {
        $this->seed(\Database\Seeders\GerenciaSeeder::class);
        $gerencia = Gerencia::query()->where('nombre', 'CH/Vacaciones')->sole();

        $this->seed(\Database\Seeders\GerenciaSeeder::class);

        $this->assertSame($gerencia->id, Gerencia::query()->where('nombre', 'CH/Vacaciones')->sole()->id);
    }

    public function test_workers_are_active_only_by_the_latest_effective_history(): void
    {
        $futureEnd = today()->addDays(30)->toDateString();
        $activeWorker = $this->workerWithHistory([
            'nt' => 'NT-ACTIVO-01',
            'nombre' => 'Ana Activa',
        ], [
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => today()->subYear()->toDateString(),
            'activo' => false,
        ]);
        $activeHistory = $activeWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => $futureEnd,
            'activo' => true,
        ]));

        $terminatedWorker = $this->workerWithHistory([
            'nt' => 'NT-BAJA-01',
            'nombre' => 'Beto Baja',
        ], [
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $previousActiveHistory = $terminatedWorker->historialLaboral()->firstOrFail();
        $terminatedHistory = $terminatedWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => today()->subDay()->toDateString(),
            'activo' => false,
        ]));

        $user = $this->userWithVacationPermissions();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('Ana Activa')
            ->assertSee('Beto Baja');

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('createVacacion')
            ->assertSee('NT-ACTIVO-01')
            ->assertDontSee('NT-BAJA-01');

        $this->assertTrue($activeHistory->activo);
        $this->assertSame($futureEnd, $activeHistory->fecha_fin->toDateString());
        $this->assertTrue($previousActiveHistory->activo);
        $this->assertNull($previousActiveHistory->fecha_fin);
        $this->assertFalse($terminatedHistory->activo);
        $this->assertNotNull($terminatedHistory->fecha_fin);
    }

    public function test_same_start_date_uses_the_larger_history_id_as_the_latest_record(): void
    {
        $worker = $this->worker(['nt' => 'NT-DESEMPATE-01']);
        $start = today()->subMonth()->toDateString();
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => $start,
            'fecha_fin' => today()->subDay()->toDateString(),
            'activo' => false,
        ]));
        $latest = $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => $start,
            'fecha_fin' => null,
            'activo' => true,
        ]));

        Livewire::actingAs($this->userWithVacationPermissions())->test(Inicio::class)
            ->call('createVacacion')
            ->assertSee('NT-DESEMPATE-01');

        $this->assertTrue($latest->activo);
    }

    public function test_vacation_list_loads_and_searches_worker_fields_and_work_site(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-VAC-SEARCH',
            'nombre' => 'Nombre Encontrable',
            'apellido_paterno' => 'Apellido Encontrable',
            'nss' => '98765432109',
            'curp' => 'CURPSEARCH00000001',
        ], [
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Busqueda Vacaciones'])->id,
        ]);
        $vacacion = $this->vacacion($worker);
        $component = Livewire::actingAs($this->userWithVacationPermissions())
            ->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->assertSee('Nombre Encontrable')
            ->assertSee($vacacion->fecha_inicio->format('d/m/Y'));

        foreach ([
            'Nombre Encontrable',
            'Apellido Encontrable',
            'NT-VAC-SEARCH',
            '98765432109',
            'CURPSEARCH00000001',
            'Obra Busqueda Vacaciones',
        ] as $term) {
            $component->set('vacacionesSearch', $term)
                ->assertSee('NT-VAC-SEARCH')
                ->assertViewHas('vacaciones', fn ($results): bool => $results->total() === 1);
        }
    }

    public function test_expedientes_search_by_worker_fields_and_current_work_site(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-EXP-SEARCH',
            'nombre' => 'Nombre Expediente',
            'apellido_paterno' => 'Apellido Expediente',
            'nss' => '12345678909',
            'curp' => 'CURPEXPEDIENTE00001',
        ], [
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Expediente'])->id,
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Departamento Expediente'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Puesto Expediente'])->id,
        ]);
        $component = Livewire::actingAs($this->userWithVacationPermissions())
            ->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee($worker->nt)
            ->assertSee('Departamento Expediente')
            ->assertSee('Puesto Expediente');

        foreach ([
            'Nombre Expediente',
            'Apellido Expediente',
            'NT-EXP-SEARCH',
            '12345678909',
            'CURPEXPEDIENTE00001',
            'Obra Expediente',
            'Departamento Expediente',
            'Puesto Expediente',
        ] as $term) {
            $component->set('workersSearch', $term)
                ->assertSee('NT-EXP-SEARCH')
                ->assertViewHas('workers', fn ($results): bool => $results->total() === 1);
        }
    }

    public function test_vacation_and_expediente_paginators_remain_independent(): void
    {
        for ($number = 1; $number <= 12; $number++) {
            $worker = $this->workerWithHistory([
                'nt' => sprintf('NT-PAGE-%03d', $number),
            ]);
            $this->vacacion($worker);
        }

        Livewire::actingAs($this->userWithVacationPermissions())->test(Inicio::class)
            ->set('vacacionesPerPage', 10)
            ->set('workersPerPage', 10)
            ->call('openSection', 'vacaciones')
            ->call('nextPage', 'vacacionesPage')
            ->assertSet('paginators.vacacionesPage', 2)
            ->call('openSection', 'expedientes')
            ->call('nextPage', 'workersPage')
            ->assertSet('paginators.vacacionesPage', 2)
            ->assertSet('paginators.workersPage', 2)
            ->set('vacacionesSearch', 'NT-PAGE-001')
            ->assertSet('paginators.vacacionesPage', 1)
            ->assertSet('paginators.workersPage', 2)
            ->set('workersSearch', 'NT-PAGE-001')
            ->assertSet('paginators.workersPage', 1)
            ->assertSet('paginators.vacacionesPage', 1);
    }

    public function test_home_metrics_and_current_and_upcoming_vacations_use_real_period_dates(): void
    {
        $currentWorker = $this->workerWithHistory(['nt' => 'NT-ACTUAL']);
        $upcomingWorker = $this->workerWithHistory(['nt' => 'NT-PROXIMA']);
        $this->vacacion($currentWorker, [
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_fin' => today()->addDay()->toDateString(),
        ]);
        $this->vacacion($upcomingWorker, [
            'fecha_inicio' => today()->addDays(10)->toDateString(),
            'fecha_fin' => today()->addDays(12)->toDateString(),
        ]);
        for ($number = 1; $number <= 5; $number++) {
            $worker = $this->workerWithHistory(['nt' => sprintf('NT-ACTUAL-%02d', $number)]);
            $this->vacacion($worker, [
                'fecha_inicio' => today()->subDay()->toDateString(),
                'fecha_fin' => today()->addDay()->toDateString(),
            ]);
        }
        $user = $this->userWithVacationPermissions();

        Livewire::actingAs($user)->test(Inicio::class)
            ->assertSee('Trabajadores activos')
            ->assertSee('Vacaciones registradas')
            ->assertSee('Actualmente de vacaciones')
            ->assertSee('Vacaciones actuales')
            ->assertSee('NT-ACTUAL')
            ->assertSee('Próximas vacaciones')
            ->assertSee('NT-PROXIMA')
            ->assertViewHas('activeWorkersCount', 7)
            ->assertViewHas('vacacionesCount', 7)
            ->assertViewHas('currentVacacionesCount', 6)
            ->assertViewHas('recentVacaciones', fn ($vacaciones): bool => $vacaciones->count() === 5);
    }

    public function test_creation_and_update_require_their_policy_actions(): void
    {
        $worker = $this->workerWithHistory();
        $viewOnly = $this->userWithVacationPermissions([
            'vacaciones' => ['view' => true, 'create' => false, 'update' => false],
        ]);

        Livewire::actingAs($viewOnly)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->assertForbidden();

        $vacacion = $this->vacacion($worker);
        Livewire::actingAs($viewOnly)->test(Inicio::class)
            ->call('editVacacion', $vacacion->id)
            ->assertForbidden();
    }

    public function test_overlapping_incapacity_warns_but_does_not_block_or_change_vacation_days(): void
    {
        $worker = $this->workerWithHistory(['nt' => 'NT-INCAP-VAC-01']);
        $incapacity = $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->addDays(10)->toDateString(),
            'fecha_termino' => today()->addDays(12)->toDateString(),
        ]);
        $user = $this->userWithVacationPermissions();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('createVacacion')
            ->set('form.trabajador_id', (string) $worker->id)
            ->set('form.fecha_inicio', today()->addDays(11)->toDateString())
            ->set('form.fecha_fin', today()->addDays(14)->toDateString())
            ->set('form.tipo', 'Programada')
            ->assertSee('las fechas seleccionadas se superponen con una incapacidad registrada')
            ->call('saveVacacion')
            ->assertHasNoErrors()
            ->assertSee('Advertencia: el periodo se superpone con una incapacidad registrada.');

        $vacacion = Vacacion::query()->sole();
        $this->assertSame(4, $vacacion->dias);
        $this->assertSame($incapacity->id, $worker->incapacidades()->sole()->id);
        $this->assertDatabaseCount('incapacidades', 1);
    }

    public function test_user_without_vacation_view_cannot_open_the_resource(): void
    {
        $user = $this->userWithVacationPermissions([
            'vacaciones' => ['view' => false],
        ]);

        $this->actingAs($user)->get('/vacaciones')->assertOk();
        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->assertForbidden();
    }

    public function test_vacation_can_be_created_with_real_schema_fields_and_active_worker(): void
    {
        $worker = $this->workerWithHistory(['nt' => 'NT-CREACION']);
        $user = $this->userWithVacationPermissions([
            'vacaciones' => ['view' => true, 'create' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->assertDontSee('wire:model="form.folio"', false)
            ->assertDontSee('wire:model="form.dias"', false)
            ->assertSee('NT-CREACION')
            ->set('form.trabajador_id', (string) $worker->id)
            ->set('form.fecha_inicio', today()->addDays(5)->toDateString())
            ->set('form.fecha_fin', today()->addDays(7)->toDateString())
            ->assertSet('form.dias', '3')
            ->assertSee('3 días')
            ->set('form.tipo', 'Programada')
            ->call('saveVacacion')
            ->assertHasNoErrors();

        $vacacion = Vacacion::query()->sole();
        $this->assertSame($worker->id, $vacacion->trabajador_id);
        $this->assertMatchesRegularExpression('/^Vacacion\/\d{2}\/\d{2}\/\d{4}$/', $vacacion->folio);
        $this->assertSame('Programada', $vacacion->tipo);
    }

    public function test_nonexistent_worker_and_invalid_dates_are_rejected(): void
    {
        Livewire::actingAs($this->userWithVacationPermissions())->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->set('form.trabajador_id', '999999')
            ->set('form.fecha_inicio', 'fecha-invalida')
            ->set('form.fecha_fin', 'fecha-invalida')
            ->set('form.dias', '70000')
            ->set('form.tipo', 'Tipo')
            ->call('saveVacacion')
            ->assertHasErrors([
                'form.trabajador_id',
                'form.fecha_inicio',
                'form.fecha_fin',
            ]);

        $this->assertDatabaseCount('vacaciones', 0);
    }

    public function test_end_date_before_start_is_rejected(): void
    {
        $worker = $this->workerWithHistory();

        Livewire::actingAs($this->userWithVacationPermissions())->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->set('form.trabajador_id', (string) $worker->id)
            ->set('form.fecha_inicio', today()->addDays(5)->toDateString())
            ->set('form.fecha_fin', today()->addDays(3)->toDateString())
            ->set('form.tipo', 'Registrada')
            ->call('saveVacacion')
            ->assertHasErrors(['form.fecha_fin']);

        $this->assertDatabaseCount('vacaciones', 0);
    }

    public function test_inclusive_day_count_and_single_day_vacation_are_computed_from_dates(): void
    {
        Carbon::setTestNow('2026-12-01 12:00:00');
        $worker = $this->workerWithHistory();
        $user = $this->userWithVacationPermissions();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->set('form.trabajador_id', (string) $worker->id)
            ->set('form.fecha_inicio', '2026-12-14')
            ->set('form.fecha_fin', '2026-12-20')
            ->assertSet('form.dias', '7')
            ->set('form.dias', '10')
            ->assertSet('form.dias', '7')
            ->set('form.tipo', 'Programada')
            ->call('saveVacacion')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vacaciones', [
            'trabajador_id' => $worker->id,
            'fecha_inicio' => '2026-12-14 00:00:00',
            'fecha_fin' => '2026-12-20 00:00:00',
            'dias' => 7,
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->set('form.trabajador_id', (string) $worker->id)
            ->set('form.fecha_inicio', '2026-12-14')
            ->set('form.fecha_fin', '2026-12-14')
            ->assertSet('form.dias', '1')
            ->set('form.tipo', 'Programada')
            ->call('saveVacacion')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vacaciones', [
            'trabajador_id' => $worker->id,
            'fecha_inicio' => '2026-12-14 00:00:00',
            'fecha_fin' => '2026-12-14 00:00:00',
            'dias' => 1,
        ]);
    }

    public function test_changing_either_date_recalculates_days_and_edit_saves_the_result(): void
    {
        Carbon::setTestNow('2026-12-01 12:00:00');
        $worker = $this->workerWithHistory();
        $vacacion = $this->vacacion($worker, [
            'fecha_inicio' => '2026-12-14',
            'fecha_fin' => '2026-12-20',
        ]);

        Livewire::actingAs($this->userWithVacationPermissions())->test(Inicio::class)
            ->call('editVacacion', $vacacion->id)
            ->assertSet('form.dias', '7')
            ->set('form.fecha_fin', '2026-12-18')
            ->assertSet('form.dias', '5')
            ->set('form.fecha_inicio', '2026-12-15')
            ->assertSet('form.dias', '4')
            ->call('saveVacacion')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vacaciones', [
            'id' => $vacacion->id,
            'fecha_inicio' => '2026-12-15 00:00:00',
            'fecha_fin' => '2026-12-18 00:00:00',
            'dias' => 4,
        ]);
    }

    public function test_api_ignores_submitted_days_on_create_and_update(): void
    {
        Carbon::setTestNow('2026-12-01 12:00:00');
        $worker = $this->workerWithHistory();
        $user = $this->userWithVacationPermissions();

        $created = $this->actingAs($user)->postJson('/api/vacaciones', [
            'trabajador_id' => $worker->id,
            'fecha_inicio' => '2026-12-14',
            'fecha_fin' => '2026-12-20',
            'dias' => 10,
            'tipo' => 'Programada',
        ])->assertCreated()
            ->assertJsonPath('dias', 7);

        $this->patchJson('/api/vacaciones/'.$created->json('id'), [
            'fecha_fin' => '2026-12-18',
            'dias' => 99,
        ])->assertOk()
            ->assertJsonPath('dias', 5);

        $this->patchJson('/api/vacaciones/'.$created->json('id'), [
            'fecha_inicio' => '2026-12-19',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_fin']);

        $this->assertDatabaseHas('vacaciones', [
            'id' => $created->json('id'),
            'fecha_inicio' => '2026-12-14 00:00:00',
            'fecha_fin' => '2026-12-18 00:00:00',
            'dias' => 5,
        ]);
    }

    public function test_expediente_link_and_route_respect_trabajador_policy(): void
    {
        $worker = $this->workerWithHistory(['nt' => 'NT-EXPEDIENTE-POLICY']);
        $allowed = $this->userWithVacationPermissions();

        Livewire::actingAs($allowed)->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee(route('trabajadores.expediente', $worker));

        $denied = $this->user(User::TIPO_CONSULTA, 'CH/Vacaciones', [
            'trabajadores' => ['view' => false],
            'historial_laboral' => ['view' => true],
        ]);
        $this->actingAs($denied)
            ->get(route('trabajadores.expediente', $worker))
            ->assertForbidden();
    }

    public function test_navigation_respects_policies_and_hides_reports_without_permissions(): void
    {
        $user = $this->userWithVacationPermissions([
            'vacaciones' => ['view' => false],
            'trabajadores' => ['view' => false],
            'historial_laboral' => ['view' => false],
        ]);

        $this->actingAs($user)->get('/vacaciones')
            ->assertOk()
            ->assertDontSee('Próximamente')
            ->assertDontSee('Reportes')
            ->assertDontSee('wire:click="openSection(\'vacaciones\')"', false)
            ->assertDontSee('wire:click="openSection(\'expedientes\')"', false);
    }

    public function test_livewire_and_api_share_server_generated_unique_folios(): void
    {
        Carbon::setTestNow('2026-12-01 12:00:00');
        $worker = $this->workerWithHistory(['nt' => 'NT-FOLIO']);
        $user = $this->userWithVacationPermissions();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->call('createVacacion')
            ->set('form.trabajador_id', (string) $worker->id)
            ->set('form.fecha_inicio', '2026-12-15')
            ->set('form.fecha_fin', '2026-12-20')
            ->set('form.tipo', 'Programada')
            ->call('saveVacacion')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vacaciones', [
            'trabajador_id' => $worker->id,
            'folio' => 'Vacacion/01/12/2026',
        ]);

        $apiCreated = $this->actingAs($user)->postJson('/api/vacaciones', [
            'trabajador_id' => $worker->id,
            'fecha_inicio' => '2026-12-15',
            'fecha_fin' => '2026-12-20',
            'dias' => 6,
            'tipo' => 'Programada',
            'folio' => 'FOLIO-MANIPULADO',
        ])->assertCreated()
            ->assertJsonPath('folio', 'Vacacion/01/12/2026/02');

        $this->patchJson('/api/vacaciones/'.$apiCreated->json('id'), [
            'folio' => 'FOLIO-MANIPULADO-ACTUALIZADO',
        ])->assertOk()
            ->assertJsonPath('folio', 'Vacacion/01/12/2026/02');

        $this->postJson('/api/vacaciones', [
            'trabajador_id' => $worker->id,
            'fecha_inicio' => '2026-12-15',
            'fecha_fin' => '2026-12-20',
            'dias' => 6,
            'tipo' => 'Programada',
            'folio' => 'FOLIO-MANIPULADO',
        ])->assertCreated()
            ->assertJsonPath('folio', 'Vacacion/01/12/2026/03');

        $this->assertDatabaseCount('vacaciones', 3);
    }

    public function test_vacation_temporal_scopes_use_inclusive_end_date(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $worker = $this->workerWithHistory();
        $upcoming = $this->vacacion($worker, [
            'fecha_inicio' => '2026-12-15',
            'fecha_fin' => '2026-12-20',
        ]);
        $throughToday = $this->vacacion($worker, [
            'fecha_inicio' => '2026-12-05',
            'fecha_fin' => '2026-12-10',
        ]);
        $finishedYesterday = $this->vacacion($worker, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-09',
        ]);

        $this->assertTrue($upcoming->esProxima());
        $this->assertTrue($throughToday->estaEnCurso());
        $this->assertFalse($throughToday->esHistorica());
        $this->assertTrue($finishedYesterday->esHistorica());
        $this->assertSame([$upcoming->id], Vacacion::proximas()->pluck('id')->all());
        $this->assertSame([$throughToday->id], Vacacion::enCurso()->pluck('id')->all());
        $this->assertSame([$finishedYesterday->id], Vacacion::historicas()->pluck('id')->all());
        $this->assertSame(
            'Finalizada',
            Vacacion::query()->findOrFail($finishedYesterday->id)->estado_vigencia,
        );
    }

    public function test_history_is_separate_read_only_and_rejects_api_mutations(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $historicWorker = $this->workerWithHistory([
            'nt' => 'NT-HISTORICO',
            'nombre' => 'Nombre Historico',
            'apellido_paterno' => 'Apellido Historico',
            'apellido_materno' => 'Materno Historico',
        ]);
        $historic = $this->vacacion($historicWorker, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-09',
        ]);
        $upcomingWorker = $this->workerWithHistory(['nt' => 'NT-FUTURO']);
        $upcoming = $this->vacacion($upcomingWorker, [
            'fecha_inicio' => '2026-12-15',
            'fecha_fin' => '2026-12-20',
        ]);
        $currentWorker = $this->workerWithHistory(['nt' => 'NT-CURSO']);
        $current = $this->vacacion($currentWorker, [
            'fecha_inicio' => '2026-12-05',
            'fecha_fin' => '2026-12-10',
        ]);
        $user = $this->userWithVacationPermissions();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'historial')
            ->assertSee('Historial de vacaciones')
            ->assertSee('NT-HISTORICO')
            ->assertSee('Nombre Historico')
            ->assertSee($historic->folio)
            ->assertSee('Finalizada')
            ->assertDontSee('NT-FUTURO')
            ->assertDontSee('NT-CURSO')
            ->assertDontSee('Editar')
            ->assertDontSee('Eliminar')
            ->assertViewHas('historialVacaciones', fn ($results): bool =>
                $results->total() === 1 && $results->first()->id === $historic->id
            );

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'historial')
            ->set('historialVacacionesSearch', 'NT-HISTORICO')
            ->assertViewHas('historialVacaciones', fn ($results): bool => $results->total() === 1)
            ->set('historialVacacionesSearch', 'Apellido Historico')
            ->assertViewHas('historialVacaciones', fn ($results): bool => $results->total() === 1)
            ->set('historialVacacionesSearch', $historic->folio)
            ->set('historialVacacionesYear', '2026')
            ->set('historialVacacionesMonth', '12')
            ->assertViewHas('historialVacaciones', fn ($results): bool => $results->total() === 1);

        Livewire::actingAs($user)->test(TrabajadorExpediente::class, ['trabajador' => $historicWorker])
            ->call('selectSection', 'vacaciones')
            ->assertSee($historic->folio)
            ->assertSee('Finalizada');

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'vacaciones')
            ->assertSee('NT-FUTURO')
            ->assertSee('NT-CURSO')
            ->assertDontSee('NT-HISTORICO')
            ->call('editVacacion', $historic->id)
            ->assertForbidden();

        Livewire::actingAs($user)->test(Inicio::class)
            ->set('vacacionId', $historic->id)
            ->call('saveVacacion')
            ->assertForbidden();

        $this->actingAs($user)->patchJson("/api/vacaciones/{$historic->id}", [
            'tipo' => 'Intento de cambio',
        ])->assertForbidden();
        $this->deleteJson("/api/vacaciones/{$historic->id}")->assertForbidden();

        $this->assertDatabaseHas('vacaciones', ['id' => $historic->id]);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('vacaciones_historicas'));
        $this->assertFalse($user->can('update', $historic));
        $this->assertFalse($user->can('delete', $historic));
        $this->assertTrue($user->can('update', $upcoming));
        $this->assertTrue($user->can('update', $current));
    }

    public function test_operational_and_historical_vacation_paginators_are_independent(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $worker = $this->workerWithHistory();

        for ($number = 0; $number < 11; $number++) {
            $this->vacacion($worker, [
                'fecha_inicio' => '2026-11-01',
                'fecha_fin' => '2026-11-03',
            ]);
            $this->vacacion($worker, [
                'fecha_inicio' => '2026-12-15',
                'fecha_fin' => '2026-12-17',
            ]);
        }

        Livewire::actingAs($this->userWithVacationPermissions())
            ->test(Inicio::class)
            ->set('vacacionesPerPage', 10)
            ->call('openSection', 'vacaciones')
            ->call('nextPage', 'vacacionesPage')
            ->assertSet('paginators.vacacionesPage', 2)
            ->call('openSection', 'historial')
            ->assertSet('paginators.vacacionesPage', 2)
            ->assertSet('paginators.historialVacacionesPage', 1)
            ->call('nextPage', 'historialVacacionesPage')
            ->assertSet('paginators.historialVacacionesPage', 2)
            ->set('historialVacacionesSearch', 'sin resultados')
            ->assertSet('paginators.historialVacacionesPage', 1)
            ->assertSet('paginators.vacacionesPage', 2);
    }

    private function user(
        string $roleName = User::TIPO_CONSULTA,
        string $gerenciaName = 'CH/Vacaciones',
        array $permissions = [],
    ): User {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);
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

    private function userWithVacationPermissions(array $overrides = []): User
    {
        $permissions = array_replace_recursive([
            'vacaciones' => ['view' => true, 'create' => true, 'update' => true],
            'trabajadores' => ['view' => true],
            'historial_laboral' => ['view' => true],
        ], $overrides);

        return $this->user(User::TIPO_ADMINISTRADOR, 'CH/Vacaciones', $permissions);
    }

    private function worker(array $attributes = []): Trabajador
    {
        return Trabajador::factory()->create($attributes);
    }

    private function workerWithHistory(array $workerAttributes = [], array $historyAttributes = []): Trabajador
    {
        $worker = $this->worker($workerAttributes);
        $worker->historialLaboral()->create($this->historyData($historyAttributes));

        return $worker;
    }

    private function historyData(array $overrides = []): array
    {
        return array_merge([
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Operaciones'])->id,
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'CH/Vacaciones'])->id,
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-001',
            'activo' => true,
            'correo_laboral' => null,
        ], $overrides);
    }

    private function vacacion(Trabajador $worker, array $overrides = []): Vacacion
    {
        return $worker->vacaciones()->create(array_merge([
            'fecha_inicio' => today()->addDays(30)->toDateString(),
            'fecha_fin' => today()->addDays(32)->toDateString(),
            'dias' => 3,
            'tipo' => 'Programada',
        ], $overrides));
    }
}
