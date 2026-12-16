<?php

namespace Tests\Feature;

use App\Livewire\Nominas\Inicio;
use App\Livewire\Trabajadores\HistorialLaboral as HistorialLaboralComponent;
use App\Models\CambioSalarial;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class NominasTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_nominas(): void
    {
        $this->get('/nominas')->assertRedirect('/login');
    }

    public function test_only_users_in_nominas_gerencia_can_open_the_panel(): void
    {
        $nominasUser = $this->user();
        $systemsUser = $this->user(User::TIPO_ADMINISTRADOR, 'Sistemas');

        $this->actingAs($nominasUser)->get('/nominas')->assertOk();
        $this->actingAs($systemsUser)->get('/nominas')->assertForbidden();
    }

    public function test_inicio_redirects_nominas_to_nominas_panel(): void
    {
        $this->actingAs($this->user())->get('/inicio')->assertRedirect('/nominas');
    }

    public function test_active_and_terminated_lists_use_each_workers_latest_effective_history(): void
    {
        $activeWorker = $this->worker([
            'nt' => 'NT-ACTIVE-01',
            'nombre' => 'Ana Activa',
        ]);
        $activeWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => today()->subYear()->toDateString(),
            'activo' => false,
        ]));
        $activeHistory = $activeWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonths(2)->toDateString(),
            'fecha_fin' => today()->addMonths(6)->toDateString(),
            'activo' => true,
            'salario_diario' => '650.00',
        ]));

        $terminatedWorker = $this->worker([
            'nt' => 'NT-BAJA-01',
            'nombre' => 'Beto Baja',
        ]);
        $previousActiveHistory = $terminatedWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]));
        $terminatedHistory = $terminatedWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonths(3)->toDateString(),
            'fecha_fin' => today()->subMonth()->toDateString(),
            'activo' => true,
            'salario_diario' => '510.00',
        ]));

        $user = $this->user(User::TIPO_ADMINISTRADOR);

        $activeList = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('Ana Activa')
            ->assertDontSee('Beto Baja');

        $activeList->assertViewHas('workers', function ($workers) use ($activeHistory): bool {
            return $workers->total() === 1
                && $workers->items()[0]->id === $activeHistory->id
                && $workers->items()[0]->activo === true
                && $workers->items()[0]->fecha_fin?->toDateString() === $activeHistory->fecha_fin->toDateString();
        });

        $terminatedList = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->assertSee('Beto Baja')
            ->assertDontSee('Ana Activa');

        $terminatedList->assertViewHas('terminatedWorkers', function ($workers) use ($terminatedHistory): bool {
            return $workers->total() === 1
                && $workers->items()[0]->id === $terminatedHistory->id
                && $workers->items()[0]->fecha_fin !== null;
        });

        $this->assertTrue($previousActiveHistory->activo);
        $this->assertNull($previousActiveHistory->fecha_fin);
        $this->assertTrue($activeHistory->fresh()->activo);
        $this->assertSame(
            today()->addMonths(6)->toDateString(),
            $activeHistory->fresh()->fecha_fin->toDateString(),
        );
        $this->assertNotNull($terminatedHistory->fecha_fin);
    }

    public function test_prior_active_history_does_not_make_a_later_termination_active(): void
    {
        $worker = $this->worker(['nt' => 'NT-REHIRE-01', 'nombre' => 'Reingreso Baja']);
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]));
        $latest = $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonths(2)->toDateString(),
            'fecha_fin' => today()->subMonth()->toDateString(),
            'activo' => false,
        ]));

        $component = Livewire::actingAs($this->user())->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->assertSee('Reingreso Baja')
            ->assertDontSee('Expedientes activos');

        $component->assertViewHas('terminatedWorkers', fn ($workers): bool => $workers->total() === 1 && $workers->items()[0]->id === $latest->id
        );
    }

    public function test_authorized_payroll_admin_can_register_baja_for_latest_active_history_and_keep_expediente(): void
    {
        $worker = $this->worker([
            'nt' => 'NT-BAJA-REG-01',
            'nombre' => 'Persona Baja',
            'apellido_paterno' => 'Prueba',
            'apellido_materno' => 'Laboral',
        ]);
        $previousHistory = $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => today()->subYear()->toDateString(),
            'activo' => false,
        ]));
        $organizationalManagement = GerenciaTrabajador::query()->create([
            'nombre' => 'Gerencia organizacional de prueba',
        ]);
        $currentHistory = $worker->historialLaboral()->create($this->historyData([
            'gerencia_trabajador_id' => $organizationalManagement->id,
            'fecha_inicio' => today()->subMonths(3)->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]));
        $payrollAdmin = $this->user(User::TIPO_ADMINISTRADOR);
        $this->assertFalse($payrollAdmin->can('update', $currentHistory));
        $this->assertFalse($payrollAdmin->can('delete', $currentHistory));

        $component = Livewire::actingAs($payrollAdmin)->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->assertSee('Registrar baja')
            ->call('openTerminationForm')
            ->assertSee($worker->nt)
            ->set('terminationForm.historial_id', (string) $currentHistory->id)
            ->assertViewHas('terminationCandidates', fn ($candidates): bool => $candidates->count() === 1 && $candidates->sole()->id === $currentHistory->id
            )
            ->assertSee('Gerencia organizacional de prueba')
            ->assertSee('Operaciones')
            ->assertSee('Operador')
            ->assertSee('Obra Norte')
            ->assertSee('Fecha de ingreso')
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination')
            ->assertHasNoErrors()
            ->assertSee('Persona Baja')
            ->assertSee('Baja')
            ->assertSee('Ver expediente');

        $this->assertSame(1, Trabajador::query()->whereKey($worker->id)->count());
        $this->assertSame(2, HistorialTrabajador::query()->where('trabajador_id', $worker->id)->count());
        $this->assertSame(false, $currentHistory->fresh()->activo);
        $this->assertSame(today()->toDateString(), $currentHistory->fresh()->fecha_fin->toDateString());
        $this->assertSame(false, $previousHistory->fresh()->activo);
        $this->assertSame(
            today()->subYear()->toDateString(),
            $previousHistory->fresh()->fecha_fin->toDateString(),
        );

        $this->actingAs($payrollAdmin)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'seccion' => 'historial-laboral',
            ]))
            ->assertOk()
            ->assertSee('Fecha de baja')
            ->assertSee(today()->format('d/m/Y'))
            ->assertSee(today()->subYear()->format('d/m/Y'))
            ->assertSee('Historial de movimientos laborales');
    }

    public function test_baja_rejects_date_before_movement_start_without_changing_history(): void
    {
        $worker = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-DATE-01']);
        $history = $worker->historialLaboral()->firstOrFail();
        $payrollAdmin = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($payrollAdmin)->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->call('registerTermination')
            ->assertHasErrors('terminationForm.fecha_baja')
            ->set('terminationForm.fecha_baja', $history->fecha_inicio->subDay()->toDateString())
            ->call('registerTermination')
            ->assertHasErrors('terminationForm.fecha_baja');

        $this->assertTrue($history->fresh()->activo);
        $this->assertNull($history->fresh()->fecha_fin);
    }

    public function test_consulta_cannot_register_a_laboral_baja(): void
    {
        $worker = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-CONSULTA-01']);
        $user = $this->user(User::TIPO_CONSULTA, 'Nóminas', [
            'trabajadores' => ['view' => true],
            'historial_laboral' => ['view' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->assertDontSee('Registrar baja')
            ->call('openTerminationForm')
            ->assertForbidden();
        Livewire::actingAs($user)->test(Inicio::class)
            ->call('registerTermination')
            ->assertForbidden();

        $this->assertTrue($worker->historialLaboral()->sole()->activo);
        $this->assertNull($worker->historialLaboral()->sole()->fecha_fin);
    }

    public function test_rehire_creates_a_new_movement_without_reactivating_or_replacing_old_history(): void
    {
        $worker = $this->worker(['nt' => 'NT-REHIRE-KEEP-01']);
        $oldHistory = $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin' => today()->subMonth()->toDateString(),
            'activo' => false,
        ]));
        $gerenciaTrabajador = GerenciaTrabajador::query()->create([
            'nombre' => 'Gerencia de reingreso',
        ]);
        $department = Departamento::query()->firstOrCreate(['nombre' => 'Operaciones']);
        $obra = Obra::query()->firstOrCreate(['nombre' => 'Obra Norte']);
        $puesto = Puesto::query()->firstOrCreate(['nombre' => 'Operador']);

        Livewire::actingAs($this->centralAdmin())
            ->test(HistorialLaboralComponent::class, ['trabajador' => $worker])
            ->set('form.gerencia_trabajador_id', $gerenciaTrabajador->id)
            ->set('form.departamento_id', $department->id)
            ->set('form.obra_id', $obra->id)
            ->set('form.puesto_id', $puesto->id)
            ->set('form.fecha_inicio', today()->toDateString())
            ->set('form.salario_base', '18000')
            ->set('form.salario_diario', '600')
            ->set('form.registro_patronal', 'REG-REINGRESO')
            ->set('form.activo', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Trabajador::query()->whereKey($worker->id)->count());
        $this->assertSame(2, $worker->historialLaboral()->count());
        $this->assertFalse($oldHistory->fresh()->activo);
        $this->assertSame(today()->subMonth()->toDateString(), $oldHistory->fresh()->fecha_fin->toDateString());
        $this->assertTrue($worker->historialLaboral()->where('id', '!=', $oldHistory->id)->sole()->activo);
    }

    public function test_expedientes_search_by_name(): void
    {
        $worker = $this->workerWithActiveHistory(['nombre' => 'Nombre Encontrable', 'nt' => 'NT-NAME-01']);
        $this->assertWorkerSearchReturns($worker, 'Nombre Encontrable');
    }

    public function test_expedientes_search_by_nt(): void
    {
        $worker = $this->workerWithActiveHistory(['nombre' => 'Trabajador NT', 'nt' => 'NT-FIND-123']);
        $this->assertWorkerSearchReturns($worker, 'NT-FIND-123');
    }

    public function test_expedientes_search_by_nss(): void
    {
        $worker = $this->workerWithActiveHistory(['nombre' => 'Trabajador NSS', 'nt' => 'NT-NSS-01', 'nss' => '98765432109']);
        $this->assertWorkerSearchReturns($worker, '98765432109');
    }

    public function test_expedientes_search_by_curp(): void
    {
        $worker = $this->workerWithActiveHistory(['nombre' => 'Trabajador CURP', 'nt' => 'NT-CURP-01', 'curp' => 'CURPSEARCH00000001']);
        $this->assertWorkerSearchReturns($worker, 'CURPSEARCH00000001');
    }

    public function test_expedientes_search_by_obra(): void
    {
        $worker = $this->workerWithActiveHistory(['nombre' => 'Trabajador Obra', 'nt' => 'NT-OBRA-01'], [
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Busqueda Nóminas'])->id,
        ]);
        $this->assertWorkerSearchReturns($worker, 'Obra Busqueda Nóminas');
    }

    public function test_expedientes_search_by_puesto(): void
    {
        $worker = $this->workerWithActiveHistory(['nombre' => 'Trabajador Puesto', 'nt' => 'NT-PUESTO-01'], [
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Puesto Busqueda Nóminas'])->id,
        ]);
        $this->assertWorkerSearchReturns($worker, 'Puesto Busqueda Nóminas');
    }

    public function test_expedientes_and_bajas_use_independent_paginators(): void
    {
        for ($number = 1; $number <= 12; $number++) {
            $this->workerWithActiveHistory(['nt' => sprintf('NT-N-%03d', $number)]);
            $this->workerWithTerminatedHistory(['nt' => sprintf('NT-B-%03d', $number)]);
        }

        Livewire::actingAs($this->user())->test(Inicio::class)
            ->set('perPage', 10)
            ->call('openSection', 'expedientes')
            ->call('nextPage', 'workersPage')
            ->assertSet('paginators.workersPage', 2)
            ->call('openSection', 'bajas')
            ->assertSet('paginators.terminatedPage', 1)
            ->call('nextPage', 'terminatedPage')
            ->assertSet('paginators.workersPage', 1)
            ->assertSet('paginators.terminatedPage', 2);
    }

    public function test_salary_is_taken_from_the_effective_history_when_history_policy_allows_it(): void
    {
        $worker = $this->worker(['nt' => 'NT-SALARY-01', 'nombre' => 'Salario Actual']);
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYear()->toDateString(),
            'fecha_fin' => today()->subMonths(2)->toDateString(),
            'activo' => false,
            'salario_diario' => '300.00',
        ]));
        $latest = $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
            'salario_diario' => '777.77',
        ]));

        Livewire::actingAs($this->user(User::TIPO_ADMINISTRADOR))->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('777.77')
            ->assertDontSee('300.00')
            ->assertSee('Expedientes');

        $this->assertSame('777.77', $latest->fresh()->salario_diario);
    }

    public function test_payroll_admin_can_register_salary_change_without_modifying_labor_history(): void
    {
        $worker = $this->workerWithActiveHistory([
            'nt' => 'NT-SALARY-CHANGE-01',
            'nombre' => 'Cambio Salarial',
        ], [
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
        ]);
        $history = $worker->historialLaboral()->sole();
        $payrollAdmin = $this->user(User::TIPO_ADMINISTRADOR);
        $effectiveDate = today()->addDays(2)->toDateString();

        Livewire::actingAs($payrollAdmin)->test(Inicio::class)
            ->call('openSection', 'salarios')
            ->assertSee('Gestión Salarial')
            ->assertSee('NT-SALARY-CHANGE-01')
            ->call('showSalaryDetail', $history->id)
            ->assertSee('Detalle salarial')
            ->assertSee('600.00')
            ->assertSee('No registrado en la estructura actual')
            ->call('openSalaryForm')
            ->set('salaryForm.salario_base', '19500.00')
            ->set('salaryForm.salario_diario', '650.00')
            ->set('salaryForm.fecha_efectiva', $effectiveDate)
            ->set('salaryForm.observaciones', 'Ajuste autorizado')
            ->call('saveSalaryChange')
            ->assertHasNoErrors();

        $change = CambioSalarial::query()->sole();
        $this->assertSame($history->id, $change->historial_trabajador_id);
        $this->assertSame($payrollAdmin->id, $change->user_id);
        $this->assertSame('18000.00', $change->salario_base_anterior);
        $this->assertSame('600.00', $change->salario_diario_anterior);
        $this->assertSame('19500.00', $change->salario_base_nuevo);
        $this->assertSame('650.00', $change->salario_diario_nuevo);
        $this->assertSame($effectiveDate, $change->fecha_efectiva->toDateString());
        $this->assertSame('Ajuste autorizado', $change->observaciones);
        $this->assertNotNull($change->created_at);
        $this->assertSame(1, Trabajador::query()->whereKey($worker->id)->count());
        $this->assertSame(1, HistorialTrabajador::query()->where('trabajador_id', $worker->id)->count());
        $this->assertSame('18000.00', $history->fresh()->salario_base);
        $this->assertSame('600.00', $history->fresh()->salario_diario);
        $this->assertSame($history->puesto_id, $history->fresh()->puesto_id);
        $this->assertSame($history->obra_id, $history->fresh()->obra_id);
        $this->assertSame($history->fecha_inicio->toDateString(), $history->fresh()->fecha_inicio->toDateString());
        $this->assertNull($history->fresh()->fecha_fin);
        $this->assertTrue($history->fresh()->activo);

        $this->travelTo(Carbon::parse($effectiveDate));
        Livewire::actingAs($payrollAdmin)->test(Inicio::class)
            ->call('openSection', 'salarios')
            ->call('showSalaryDetail', $history->id)
            ->assertViewHas('selectedSalaryHistory', function (HistorialTrabajador $salaryHistory) use ($effectiveDate): bool {
                return $salaryHistory->salario_base_vigente === '19500.00'
                    && $salaryHistory->salario_diario_vigente === '650.00'
                    && $salaryHistory->inicio_vigencia_salarial?->toDateString() === $effectiveDate;
            });
    }

    public function test_salary_modification_is_limited_to_payroll_administrators(): void
    {
        $worker = $this->workerWithActiveHistory(['nt' => 'NT-SALARY-PERMISSIONS']);
        $history = $worker->historialLaboral()->sole();
        $payrollConsult = $this->user(User::TIPO_CONSULTA);
        $otherManagementAdmin = $this->user(User::TIPO_ADMINISTRADOR, 'Sistemas');

        Livewire::actingAs($payrollConsult)->test(Inicio::class)
            ->call('openSection', 'salarios')
            ->call('showSalaryDetail', $history->id)
            ->assertSee('Detalle salarial')
            ->assertDontSee('Modificar salario')
            ->call('openSalaryForm')
            ->assertForbidden();

        $this->assertFalse($payrollConsult->can('create', CambioSalarial::class));
        $this->assertFalse($otherManagementAdmin->can('viewAny', CambioSalarial::class));
        $this->assertFalse($otherManagementAdmin->can('create', CambioSalarial::class));
        $this->assertDatabaseCount('cambios_salariales', 0);
    }

    public function test_salary_directory_filters_by_labor_status_and_searches_workers(): void
    {
        $activeWorker = $this->workerWithActiveHistory([
            'nt' => 'NT-SALARY-ACTIVE',
            'nombre' => 'Salario Activo',
        ]);
        $terminatedWorker = $this->workerWithTerminatedHistory([
            'nt' => 'NT-SALARY-TERMINATED',
            'nombre' => 'Salario Baja',
        ]);

        $directory = Livewire::actingAs($this->user())->test(Inicio::class)
            ->call('openSection', 'salarios')
            ->assertSee('NT-SALARY-ACTIVE')
            ->assertDontSee('NT-SALARY-TERMINATED')
            ->set('salaryStatus', 'bajas')
            ->assertSee('NT-SALARY-TERMINATED')
            ->assertDontSee('NT-SALARY-ACTIVE')
            ->set('salaryStatus', 'todos')
            ->assertSee('NT-SALARY-ACTIVE')
            ->assertSee('NT-SALARY-TERMINATED')
            ->set('search', 'NT-SALARY-ACTIVE')
            ->assertSee('Salario Activo')
            ->assertDontSee('Salario Baja');

        $this->assertSame(1, Trabajador::query()->whereKey($activeWorker->id)->count());
        $this->assertSame(1, Trabajador::query()->whereKey($terminatedWorker->id)->count());
    }

    public function test_current_salary_uses_latest_change_effective_on_or_before_today(): void
    {
        $worker = $this->workerWithActiveHistory(['nt' => 'NT-SALARY-LATEST']);
        $history = $worker->historialLaboral()->sole();
        $payrollAdmin = $this->user(User::TIPO_ADMINISTRADOR);

        $history->cambiosSalariales()->create([
            'user_id' => $payrollAdmin->id,
            'salario_base_anterior' => '18000.00',
            'salario_diario_anterior' => '600.00',
            'salario_base_nuevo' => '18600.00',
            'salario_diario_nuevo' => '620.00',
            'fecha_efectiva' => today()->subDay()->toDateString(),
        ]);
        $history->cambiosSalariales()->create([
            'user_id' => $payrollAdmin->id,
            'salario_base_anterior' => '18600.00',
            'salario_diario_anterior' => '620.00',
            'salario_base_nuevo' => '19200.00',
            'salario_diario_nuevo' => '640.00',
            'fecha_efectiva' => today()->toDateString(),
        ]);

        Livewire::actingAs($this->user())->test(Inicio::class)
            ->call('openSection', 'salarios')
            ->call('showSalaryDetail', $history->id)
            ->assertViewHas('selectedSalaryHistory', fn (HistorialTrabajador $salaryHistory): bool => $salaryHistory->salario_base_vigente === '19200.00'
                    && $salaryHistory->salario_diario_vigente === '640.00'
            );
    }

    public function test_salary_change_rejects_negative_or_empty_amounts(): void
    {
        $worker = $this->workerWithActiveHistory(['nt' => 'NT-SALARY-INVALID']);
        $history = $worker->historialLaboral()->sole();

        Livewire::actingAs($this->user(User::TIPO_ADMINISTRADOR))->test(Inicio::class)
            ->call('openSection', 'salarios')
            ->call('showSalaryDetail', $history->id)
            ->call('openSalaryForm')
            ->set('salaryForm.salario_base', '-1')
            ->set('salaryForm.salario_diario', '')
            ->set('salaryForm.fecha_efectiva', today()->toDateString())
            ->call('saveSalaryChange')
            ->assertHasErrors([
                'salaryForm.salario_base' => 'min',
                'salaryForm.salario_diario' => 'required',
            ]);

        $this->assertDatabaseCount('cambios_salariales', 0);
    }

    public function test_salary_is_not_loaded_or_shown_without_history_view_permission(): void
    {
        $this->workerWithActiveHistory([
            'nt' => 'NT-SALARY-HIDDEN',
            'nombre' => 'Salario Oculto',
        ], ['salario_diario' => '888.88']);
        $user = $this->user(User::TIPO_CONSULTA, 'Nóminas', [
            'trabajadores' => ['view' => true],
            'historial_laboral' => ['view' => false],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('Salario Oculto')
            ->assertDontSee('Salario diario')
            ->assertDontSee('888.88')
            ->assertViewHas('workers', fn ($workers): bool => ! array_key_exists('salario_diario', $workers->items()[0]->getAttributes())
            );
    }

    public function test_worker_expediente_route_and_link_respect_trabajador_policy(): void
    {
        $worker = $this->workerWithActiveHistory(['nt' => 'NT-POLICY-01', 'nombre' => 'Policy Nóminas']);
        $user = $this->user(User::TIPO_CONSULTA, 'Nóminas', [
            'trabajadores' => ['view' => false],
        ]);

        $this->actingAs($user)->get(route('trabajadores.expediente', $worker))->assertForbidden();
        $this->actingAs($user)->get('/nominas')->assertOk()->assertDontSee('Expedientes');

        $permitted = $this->user(User::TIPO_CONSULTA, 'Nóminas', [
            'trabajadores' => ['view' => true],
        ]);
        $this->actingAs($permitted)->get(route('trabajadores.expediente', $worker))->assertOk();
    }

    public function test_incapacities_section_requires_policy_view_permission(): void
    {
        $user = $this->user(User::TIPO_CONSULTA, 'Nóminas', [
            'incapacidades' => ['view' => false],
        ]);

        $this->actingAs($user)->get('/nominas')->assertOk()->assertDontSee('Incapacidades');
        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'incapacidades')
            ->assertForbidden();
        $this->actingAs($user)->getJson('/api/incapacidades')->assertForbidden();
    }

    public function test_incapacities_can_be_created_and_updated_only_with_policy_permissions(): void
    {
        $worker = $this->worker(['nt' => 'NT-INCAP-01', 'nombre' => 'Persona Incapacidad']);
        $user = $this->user(User::TIPO_ADMINISTRADOR, 'Nóminas', [
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => true, 'create' => true, 'update' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'incapacidades')
            ->call('createIncapacity')
            ->set('incapacityForm.trabajador_id', (string) $worker->id)
            ->set('incapacityForm.tipo', 'Enfermedad general')
            ->set('incapacityForm.fecha_inicio', today()->subDay()->toDateString())
            ->set('incapacityForm.fecha_termino', today()->addDays(3)->toDateString())
            ->call('saveIncapacity')
            ->assertHasNoErrors()
            ->assertDontSee('Registrar incapacidad');

        $incapacity = Incapacidad::query()->sole();
        $this->assertSame($worker->id, $incapacity->trabajador_id);
        $this->assertSame('Enfermedad general', $incapacity->tipo);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'incapacidades')
            ->call('editIncapacity', $incapacity->id)
            ->set('incapacityForm.tipo', 'Riesgo de trabajo')
            ->call('saveIncapacity')
            ->assertHasNoErrors();

        $this->assertSame('Riesgo de trabajo', $incapacity->fresh()->tipo);
    }

    public function test_payroll_rejects_future_incapacity_start_dates(): void
    {
        $worker = $this->worker(['nt' => 'NT-INCAP-FUTURE-01']);
        $user = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'incapacidades')
            ->call('createIncapacity')
            ->set('incapacityForm.trabajador_id', (string) $worker->id)
            ->set('incapacityForm.tipo', 'Enfermedad general')
            ->set('incapacityForm.fecha_inicio', today()->addDay()->toDateString())
            ->set('incapacityForm.fecha_termino', today()->addDays(3)->toDateString())
            ->call('saveIncapacity')
            ->assertHasErrors('incapacityForm.fecha_inicio');

        $this->assertDatabaseCount('incapacidades', 0);
    }

    public function test_incapacity_history_keeps_finalized_records_with_search_and_period_filters(): void
    {
        $recentWorker = $this->worker([
            'nt' => 'NT-INCAP-HISTORY-01',
            'nombre' => 'Historial Reciente',
            'curp' => 'CURPHISTORIAL0000001',
        ]);
        $recentWorker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDays(20)->toDateString(),
            'fecha_termino' => today()->subDays(15)->toDateString(),
        ]);
        $oldWorker = $this->worker([
            'nt' => 'NT-INCAP-HISTORY-02',
            'nombre' => 'Historial Antiguo',
        ]);
        $oldWorker->incapacidades()->create([
            'tipo' => 'Accidente',
            'fecha_inicio' => today()->subMonths(14)->toDateString(),
            'fecha_termino' => today()->subMonths(13)->toDateString(),
        ]);

        $component = Livewire::actingAs($this->user())->test(Inicio::class)
            ->call('openSection', 'historial-incapacidades')
            ->assertSee('NT-INCAP-HISTORY-01')
            ->assertDontSee('NT-INCAP-HISTORY-02')
            ->assertSee('Finalizada')
            ->set('search', 'CURPHISTORIAL0000001')
            ->assertSee('Historial Reciente')
            ->assertDontSee('Historial Antiguo')
            ->set('incapacitiesPeriod', 'all')
            ->set('search', 'NT-INCAP-HISTORY-02')
            ->assertSee('Historial Antiguo');

        $component->assertViewHas('incapacityHistory', fn ($records): bool => $records->total() === 1);
        $this->assertDatabaseCount('incapacidades', 2);
    }

    public function test_payroll_dashboard_shows_active_finalized_and_twelve_month_statistics(): void
    {
        $worker = $this->workerWithActiveHistory([
            'nt' => 'NT-INCAP-METRICS',
            'nombre' => 'Métrica Incapacidad',
        ]);
        $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDays(8)->toDateString(),
            'fecha_termino' => today()->subDays(5)->toDateString(),
        ]);
        $worker->incapacidades()->create([
            'tipo' => 'Riesgo de trabajo',
            'fecha_inicio' => today()->subDays(1)->toDateString(),
            'fecha_termino' => today()->addDays(3)->toDateString(),
        ]);

        Livewire::actingAs($this->user())->test(Inicio::class)
            ->assertSee('Trabajadores activos')
            ->assertSee('Incapacidades vigentes')
            ->assertSee('Incapacidades finalizadas')
            ->assertSee('Incapacidades de los últimos 12 meses')
            ->assertViewHas('activeCount', 1)
            ->assertViewHas('currentIncapacityCount', 1)
            ->assertViewHas('finalizedIncapacityCount', 1)
            ->assertViewHas('incapacityStatistics', function (array $statistics): bool {
                return $statistics['incapacidades'] === 2
                    && $statistics['dias'] === 6
                    && $statistics['trabajadores'] === 1;
            });
    }

    public function test_incapacity_edit_does_not_allow_update_without_viewing_the_record(): void
    {
        $worker = $this->worker(['nt' => 'NT-INCAP-02']);
        $incapacity = $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ]);
        $user = $this->user(User::TIPO_ADMINISTRADOR, 'Nóminas', [
            'trabajadores' => ['view' => true],
            'incapacidades' => ['view' => false, 'update' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('editIncapacity', $incapacity->id)
            ->assertForbidden();
    }

    public function test_existing_panel_routes_are_unchanged(): void
    {
        $cases = [
            [
                'user' => $this->centralAdmin(),
                'expected' => '/admin',
            ],
            [
                'user' => $this->user(User::TIPO_CONSULTA, 'Sistemas'),
                'expected' => '/sistemas',
            ],
            [
                'user' => $this->user(User::TIPO_CONSULTA, 'Psicología'),
                'expected' => '/psicologia',
            ],
            [
                'user' => $this->user(User::TIPO_CONSULTA, 'Reclutamiento'),
                'expected' => '/reclutamiento',
            ],
            [
                'user' => $this->user(User::TIPO_CONSULTA, 'Seguridad'),
                'expected' => '/seguridad',
            ],
            [
                'user' => $this->user(User::TIPO_CONSULTA, 'Nóminas'),
                'expected' => '/nominas',
            ],
        ];

        foreach ($cases as $case) {
            $this->actingAs($case['user'])
                ->get('/inicio')
                ->assertRedirect($case['expected']);
        }
    }

    public function test_reports_are_available_to_users_with_report_permissions(): void
    {
        $this->actingAs($this->user())->get('/nominas')
            ->assertOk()
            ->assertSee('Reportes')
            ->assertDontSee('Próximamente');
    }

    private function assertWorkerSearchReturns(Trabajador $worker, string $term): void
    {
        Livewire::actingAs($this->user())->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->set('search', $term)
            ->assertSee($worker->nt);
    }

    private function user(
        string $roleName = User::TIPO_CONSULTA,
        string $gerenciaName = 'Nóminas',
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

    private function centralAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Admin']);
        $role = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);

        return User::factory()->create([
            'email' => 'adminusers@cavi.com',
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }

    private function worker(array $attributes = []): Trabajador
    {
        return Trabajador::factory()->create($attributes);
    }

    private function workerWithActiveHistory(array $workerAttributes = [], array $historyAttributes = []): Trabajador
    {
        return $this->workerWithHistory($workerAttributes, array_merge([
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ], $historyAttributes));
    }

    private function workerWithTerminatedHistory(array $workerAttributes = [], array $historyAttributes = []): Trabajador
    {
        return $this->workerWithHistory($workerAttributes, array_merge([
            'fecha_inicio' => today()->subMonths(2)->toDateString(),
            'fecha_fin' => today()->subMonth()->toDateString(),
            'activo' => false,
        ], $historyAttributes));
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
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Nóminas'])->id,
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-001',
            'activo' => true,
            'correo_laboral' => null,
        ], $overrides);
    }
}
