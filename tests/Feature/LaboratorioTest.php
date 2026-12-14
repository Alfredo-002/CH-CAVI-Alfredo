<?php

namespace Tests\Feature;

use App\Livewire\Laboratorio\Inicio;
use App\Models\Clinico;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaboratorioTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_laboratorio(): void
    {
        $this->get('/laboratorio')->assertRedirect('/login');
    }

    public function test_only_users_in_laboratorio_gerencia_can_open_the_panel(): void
    {
        $this->actingAs($this->user())->get('/laboratorio')->assertOk();
        $this->actingAs($this->user(User::TIPO_CONSULTA, 'Sistemas'))
            ->get('/laboratorio')
            ->assertForbidden();
    }

    public function test_inicio_redirects_laboratorio_to_its_panel(): void
    {
        $this->actingAs($this->user())->get('/inicio')->assertRedirect('/laboratorio');
    }

    public function test_expedientes_use_worker_blood_type_and_clinical_relations(): void
    {
        $worker = $this->worker([
            'nombre' => 'Expediente Laboratorio',
            'nt' => 'NT-LAB-EXP',
            'nss' => '12345678901',
        ]);
        $worker->evaluacionesClinicas()->create($this->evaluationData($worker));

        Livewire::actingAs($this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => true],
        ]))->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('Expediente Laboratorio')
            ->assertSee('NT-LAB-EXP')
            ->assertSee('12345678901')
            ->assertSee($worker->tipoSangre->nombre)
            ->assertSee('1');
    }

    public function test_expedientes_search_by_name_nt_nss_and_curp(): void
    {
        $workerData = [
            ['nombre' => 'Nombre Buscado Lab', 'nt' => 'NT-LAB-NAME'],
            ['nombre' => 'Trabajador NT Lab', 'nt' => 'NT-LAB-SEARCH'],
            ['nombre' => 'Trabajador NSS Lab', 'nt' => 'NT-LAB-NSS', 'nss' => '98765432109'],
            ['nombre' => 'Trabajador CURP Lab', 'nt' => 'NT-LAB-CURP', 'curp' => 'CURPLABORATORIO0001'],
        ];
        $terms = ['Nombre Buscado Lab', 'NT-LAB-SEARCH', '98765432109', 'CURPLABORATORIO0001'];
        $workers = [];

        foreach ($workerData as $attributes) {
            $workers[] = $this->worker($attributes);
        }

        $user = $this->userWithPermissions(['trabajadores' => ['view' => true]]);

        foreach ($terms as $index => $term) {
            Livewire::actingAs($user)->test(Inicio::class)
                ->call('openSection', 'expedientes')
                ->set('search', $term)
                ->assertSee($workers[$index]->nt)
                ->assertViewHas('workers', fn ($results): bool => $results->total() === 1);
        }
    }

    public function test_expedientes_and_evaluations_have_independent_paginators(): void
    {
        $user = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => true],
        ]);

        for ($number = 1; $number <= 12; $number++) {
            $worker = $this->worker(['nt' => sprintf('NT-LAB-%03d', $number)]);
            $worker->evaluacionesClinicas()->create($this->evaluationData($worker));
        }

        Livewire::actingAs($user)->test(Inicio::class)
            ->set('perPage', 10)
            ->call('openSection', 'expedientes')
            ->call('nextPage', 'workersPage')
            ->call('nextPage', 'evaluationsPage')
            ->assertSet('paginators.workersPage', 2)
            ->assertSet('paginators.evaluationsPage', 2)
            ->call('previousPage', 'workersPage')
            ->assertSet('paginators.workersPage', 1)
            ->assertSet('paginators.evaluationsPage', 2);
    }

    public function test_opening_worker_expediente_respects_trabajador_policy(): void
    {
        $worker = $this->worker();
        $user = $this->userWithPermissions([
            'trabajadores' => ['view' => false],
            'clinicos' => ['view' => true],
        ]);

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', $worker))
            ->assertForbidden();
    }

    public function test_clinical_evaluations_are_created_with_real_clinico_fields(): void
    {
        $worker = $this->workerWithActiveHistory();
        $user = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => true, 'create' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'evaluaciones')
            ->call('createEvaluation')
            ->set('evaluationForm', $this->evaluationData($worker, [
                'tipo_examen' => 'Ingreso',
                'glucosa' => '112.50',
                'descripcion' => 'Observación clínica existente',
            ]))
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $evaluation = Clinico::query()->sole();
        $this->assertSame($worker->id, $evaluation->trabajador_id);
        $this->assertSame('Ingreso', $evaluation->tipo_examen);
        $this->assertSame('112.50', $evaluation->glucosa);
        $this->assertSame('Observación clínica existente', $evaluation->descripcion);
    }

    public function test_evaluation_actions_open_the_same_global_worker_and_clinical_record(): void
    {
        $worker = $this->worker([
            'nt' => 'NT-LAB-OPEN',
            'nombre' => 'Trabajador Laboratorio',
        ]);
        $evaluation = $worker->evaluacionesClinicas()->create($this->evaluationData($worker, [
            'fecha_evaluacion' => '2026-11-26',
            'tipo_examen' => 'Ingreso',
            'descripcion' => 'Detalle existente en Clinico',
        ]));
        $user = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => true],
        ]);
        $viewEvaluationUrl = route('trabajadores.expediente', [
            'trabajador' => $worker,
            'seccion' => 'evaluaciones-clinicas',
            'origen' => 'laboratorio',
            'evaluacion' => $evaluation->id,
        ]);
        $openWorkerUrl = route('trabajadores.expediente', [
            'trabajador' => $worker,
            'origen' => 'laboratorio',
        ]);

        $this->actingAs($user)->get('/laboratorio')
            ->assertOk()
            ->assertSee('Ver evaluación')
            ->assertSee('Abrir expediente')
            ->assertSee($viewEvaluationUrl)
            ->assertSee($openWorkerUrl);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'evaluaciones')
            ->assertSee('26/11/2026')
            ->assertSee('Ingreso')
            ->assertSee($viewEvaluationUrl)
            ->assertSee($openWorkerUrl);

        $this->actingAs($user)->get($viewEvaluationUrl)
            ->assertOk()
            ->assertSee('Evaluación clínica #'.$evaluation->id)
            ->assertSee('Detalle existente en Clinico')
            ->assertSee(route('laboratorio.inicio'))
            ->assertSee('Regresar a Laboratorio');

        $this->assertSame(1, Clinico::query()->count());
        $this->assertSame(1, Trabajador::query()->count());
        $this->assertSame($worker->id, $evaluation->fresh()->trabajador_id);
    }

    public function test_laboratorio_consulta_role_can_view_but_cannot_mutate_clinical_evaluations(): void
    {
        $worker = $this->worker();
        $evaluation = $worker->evaluacionesClinicas()->create($this->evaluationData($worker));
        $user = $this->user(User::TIPO_CONSULTA, 'Laboratorio');

        $this->assertTrue($user->can('viewAny', Clinico::class));
        $this->assertTrue($user->can('view', $evaluation));
        $this->assertFalse($user->can('create', Clinico::class));
        $this->assertFalse($user->can('update', $evaluation));

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'evaluaciones')
            ->assertSee('Periódico')
            ->call('editEvaluation', $evaluation->id)
            ->assertForbidden();

        $this->assertSame('Periódico', $evaluation->fresh()->tipo_examen);
    }

    public function test_worker_view_permission_does_not_grant_clinical_access_through_a_manual_url(): void
    {
        $worker = $this->worker();
        $user = $this->user(User::TIPO_ADMINISTRADOR, 'Sistemas');
        $url = route('trabajadores.expediente', [
            'trabajador' => $worker,
            'seccion' => 'evaluaciones-clinicas',
            'origen' => 'laboratorio',
        ]);

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', $worker))
            ->assertOk()
            ->assertDontSee('Evaluaciones clínicas');

        $this->actingAs($user)->get($url)->assertForbidden();
    }

    public function test_clinical_evaluation_update_uses_the_real_id_and_policy(): void
    {
        $worker = $this->worker();
        $evaluation = $worker->evaluacionesClinicas()->create($this->evaluationData($worker));
        $user = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => true, 'update' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'evaluaciones')
            ->call('editEvaluation', $evaluation->id)
            ->assertSet('editingEvaluationId', $evaluation->id)
            ->set('evaluationForm.tipo_examen', 'Seguimiento')
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $this->assertSame('Seguimiento', $evaluation->fresh()->tipo_examen);
        $this->assertDatabaseCount('clinicos', 1);
    }

    public function test_clinical_create_and_update_require_their_policy_actions(): void
    {
        $worker = $this->worker();
        $evaluation = $worker->evaluacionesClinicas()->create($this->evaluationData($worker));
        $viewOnly = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => true],
        ]);

        Livewire::actingAs($viewOnly)->test(Inicio::class)
            ->call('createEvaluation')
            ->assertForbidden();

        Livewire::actingAs($viewOnly)->test(Inicio::class)
            ->call('editEvaluation', $evaluation->id)
            ->assertForbidden();
    }

    public function test_user_without_clinical_view_cannot_see_clinical_data_or_open_evaluations(): void
    {
        $worker = $this->worker();
        $worker->evaluacionesClinicas()->create($this->evaluationData($worker, [
            'glucosa' => '9876.54',
        ]));
        $user = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => false],
        ]);

        $this->actingAs($user)->get('/laboratorio')
            ->assertOk()
            ->assertDontSee('9876.54')
            ->assertDontSee('Evaluaciones');

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'evaluaciones')
            ->assertForbidden();
    }

    public function test_incapacity_summary_is_hidden_without_policy_view_permission(): void
    {
        $worker = $this->worker();
        $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDay()->toDateString(),
        ]);

        $withPermission = $this->user(User::TIPO_ADMINISTRADOR, 'Laboratorio', [
            'incapacidades' => ['view' => true],
        ]);
        $withoutPermission = $this->user(User::TIPO_ADMINISTRADOR, 'Laboratorio', [
            'incapacidades' => ['view' => false],
        ]);

        $this->assertFalse($withPermission->canAccess('incapacidades', 'view'));

        $withPermissionPage = Livewire::actingAs($withPermission)->test(Inicio::class);
        $withPermissionPage->assertDontSee('Incapacidades vigentes')
            ->assertViewHas('currentIncapacityCount', null);

        Livewire::actingAs($withoutPermission)->test(Inicio::class)
            ->assertDontSee('Incapacidades vigentes')
            ->assertViewHas('currentIncapacityCount', null);

        $this->assertSame(1, Incapacidad::query()->count());
    }

    public function test_worker_directory_shows_availability_without_medical_details_or_incapacity_policy(): void
    {
        $worker = $this->worker();
        HistorialTrabajador::query()->create([
            'trabajador_id' => $worker->id,
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Lab Operaciones'])->id,
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Lab Obra'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Lab Puesto'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Laboratorio'])->id,
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-LAB-001',
            'activo' => true,
        ]);
        $worker->incapacidades()->create([
            'tipo' => 'Resultado clínico reservado',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ]);
        $user = $this->user();
        $this->assertFalse($user->can('viewAny', Incapacidad::class));

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'expedientes')
            ->assertSee('Disponibilidad')
            ->assertSee('Incapacitado')
            ->assertDontSee('Resultado clínico reservado');
    }

    public function test_menu_follows_resource_permissions_and_reports_remain_upcoming(): void
    {
        $workerOnly = $this->userWithPermissions([
            'trabajadores' => ['view' => true],
            'clinicos' => ['view' => false],
        ]);
        $clinicalOnly = $this->userWithPermissions([
            'trabajadores' => ['view' => false],
            'clinicos' => ['view' => true],
        ]);

        $this->actingAs($workerOnly)->get('/laboratorio')
            ->assertSee('Expedientes')
            ->assertDontSee('Evaluaciones clínicas');

        $this->actingAs($clinicalOnly)->get('/laboratorio')
            ->assertDontSee('Expedientes')
            ->assertSee('Evaluaciones clínicas')
            ->assertSee('Reportes')
            ->assertDontSee('Próximamente');
    }

    public function test_existing_gerencias_redirect_to_their_panels(): void
    {
        $admin = $this->centralAdmin();
        $cases = [
            ['Sistemas', '/sistemas'],
            ['Psicología', '/psicologia'],
            ['Reclutamiento', '/reclutamiento'],
            ['Seguridad', '/seguridad'],
            ['Nóminas', '/nominas'],
        ];

        $this->actingAs($admin)->get('/inicio')->assertRedirect('/admin');

        foreach ($cases as [$gerencia, $panel]) {
            $user = $this->user(User::TIPO_CONSULTA, $gerencia);
            $this->actingAs($user)->get('/inicio')->assertRedirect($panel);
        }
    }

    private function user(
        string $roleName = User::TIPO_CONSULTA,
        string $gerenciaName = 'Laboratorio',
    ): User {
        return User::factory()->create([
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate(['nombre' => $roleName])->id,
        ]);
    }

    private function userWithPermissions(array $permissions): User
    {
        $gerencia = array_key_exists('incapacidades', $permissions) ? 'Nóminas' : 'Laboratorio';
        $user = $this->user(User::TIPO_ADMINISTRADOR, $gerencia);

        foreach (AccessControl::MODULES as $module => $label) {
            foreach (AccessControl::ACTIONS as $action => $actionLabel) {
                $user->permissions()->create([
                    'module' => $module,
                    'action' => $action,
                    'allowed' => false,
                ]);
            }
        }

        foreach ($permissions as $module => $actions) {
            foreach ($actions as $action => $allowed) {
                $user->permissions()->where('module', $module)
                    ->where('action', $action)
                    ->update(['allowed' => $allowed]);
            }
        }

        return $user->fresh();
    }

    private function centralAdmin(): User
    {
        return User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate([
                'nombre' => User::TIPO_ADMINISTRADOR,
            ])->id,
        ]);
    }

    private function worker(array $attributes = []): Trabajador
    {
        return Trabajador::factory()->create($attributes);
    }

    private function workerWithActiveHistory(array $attributes = []): Trabajador
    {
        $worker = $this->worker($attributes);
        $worker->historialLaboral()->create([
            'departamento_id'   => Departamento::query()->firstOrCreate(['nombre' => 'Operaciones'])->id,
            'obra_id'           => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'puesto_id'         => Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id,
            'gerencia_id'       => Gerencia::query()->firstOrCreate(['nombre' => 'Laboratorio'])->id,
            'fecha_inicio'      => today()->subMonth()->toDateString(),
            'fecha_fin'         => null,
            'salario_base'      => '18000.00',
            'salario_diario'    => '600.00',
            'registro_patronal' => 'REG-LAB-001',
            'activo'            => true,
            'correo_laboral'    => null,
        ]);

        return $worker;
    }

    private function evaluationData(Trabajador $worker, array $overrides = []): array
    {
        return array_merge([
            'trabajador_id' => $worker->id,
            'tipo_examen' => 'Periódico',
            'fecha_evaluacion' => today()->toDateString(),
            'peso' => '70.00',
            'talla' => '170.00',
            'imc' => '24.22',
            'tas' => '120',
            'tad' => '80',
            'glucosa' => '90.00',
            'colesterol' => '180.00',
            'trigliceridos' => '120.00',
            'urea' => '25.00',
            'hemoglobina' => '14.00',
            'usa_lentes' => false,
            'disminucion_visual' => false,
            'alergias' => false,
            'tipo_alergias' => null,
            'caso_especial' => null,
            'descripcion_caso' => false,
            'apto_ta' => true,
            'apto_er' => true,
            'apto_ec' => true,
            'apto_cm' => true,
            'apto_v' => true,
            'apto_cs' => true,
            'radiografia' => null,
            'descripcion' => null,
        ], $overrides);
    }
}
