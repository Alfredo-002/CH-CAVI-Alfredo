<?php

namespace Tests\Feature;

use App\Livewire\Reclutamiento\Inicio;
use App\Models\Candidato;
use App\Models\Departamento;
use App\Models\EquipoElectronico;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Postulacion;
use App\Models\Puesto;
use App\Models\Trabajador;
use App\Models\TipoUsuarioCh;
use App\Models\User;
use App\Models\Vacante;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReclutamientoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_catalog_registers_reclutamiento(): void
    {
        $this->assertDatabaseHas('gerencias', ['nombre' => 'Reclutamiento']);
    }

    public function test_vacante_and_postulacion_relations_work(): void
    {
        [$vacante, $candidato] = $this->createVacanteAndCandidato();
        $postulacion = Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'recibido',
            'fecha_postulacion' => now(),
        ]);

        $this->assertTrue($vacante->postulaciones()->whereKey($postulacion->id)->exists());
        $this->assertTrue($candidato->postulaciones()->whereKey($postulacion->id)->exists());
        $this->assertSame($vacante->id, $postulacion->vacante->id);
        $this->assertSame($candidato->id, $postulacion->candidato->id);
    }

    public function test_worker_directory_shows_current_availability_without_exposing_incapacity_details(): void
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Reclutamiento']);
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-RECLUTAMIENTO-INCAP',
            'nombre' => 'Directorio Incapacidad',
        ]);
        $this->createHistory(
            $worker,
            Obra::query()->firstOrCreate(['nombre' => 'Obra Reclutamiento']),
            Departamento::query()->firstOrCreate(['nombre' => 'Departamento Reclutamiento']),
            Puesto::query()->firstOrCreate(['nombre' => 'Puesto Reclutamiento']),
        );
        $worker->incapacidades()->create([
            'tipo' => 'Dato médico restringido',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ]);

        Livewire::actingAs($this->user($gerencia))->test(Inicio::class)
            ->call('openSection', 'trabajadores')
            ->assertSee('Disponibilidad laboral')
            ->assertSee('Incapacitado')
            ->assertDontSee('Dato médico restringido');
    }

    public function test_worker_directory_and_catalog_workers_prefer_organizational_gerencia_with_legacy_fallback(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra gerencias prueba']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento gerencias prueba']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto gerencias prueba']);
        $organizationalGerencia = GerenciaTrabajador::query()->create([
            'nombre' => 'Gerencia organizacional visible',
        ]);
        $modernAccessGerencia = Gerencia::query()->create(['nombre' => 'Gerencia de acceso moderna']);
        $legacyGerencia = Gerencia::query()->create(['nombre' => 'Gerencia histórica de respaldo']);

        $organizationalWorker = Trabajador::factory()->create([
            'nt' => 'NT-GERENCIA-ORG',
            'nombre' => 'Trabajador Organizacional',
        ]);
        $this->createHistory($organizationalWorker, $obra, $departamento, $puesto, [
            'gerencia_id' => $modernAccessGerencia->id,
            'gerencia_trabajador_id' => $organizationalGerencia->id,
        ]);

        $legacyWorker = Trabajador::factory()->create([
            'nt' => 'NT-GERENCIA-LEGACY',
            'nombre' => 'Trabajador Histórico',
        ]);
        $this->createHistory($legacyWorker, $obra, $departamento, $puesto, [
            'gerencia_id' => $legacyGerencia->id,
        ]);

        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'trabajadores')
            ->assertSee('Gerencia organizacional visible')
            ->assertSee('Gerencia histórica de respaldo')
            ->assertDontSee('Gerencia de acceso moderna');

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->call('showCatalogWorkers', 'puestos', $puesto->id)
            ->assertSee('Gerencia organizacional visible')
            ->assertSee('Gerencia histórica de respaldo')
            ->assertDontSee('Gerencia de acceso moderna');
    }

    public function test_duplicate_candidate_vacante_is_rejected_but_other_vacante_is_allowed(): void
    {
        [$vacante, $candidato] = $this->createVacanteAndCandidato();
        Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'recibido',
            'fecha_postulacion' => now(),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'revision',
            'fecha_postulacion' => now(),
        ]);
    }

    public function test_same_candidate_can_postulate_to_another_vacancy(): void
    {
        [$vacante, $candidato] = $this->createVacanteAndCandidato();
        $otraVacante = Vacante::create([
            'puesto_id' => Puesto::create(['nombre' => 'Ayudante'])->id,
            'departamento_id' => $vacante->departamento_id,
            'gerencia_id' => $vacante->gerencia_id,
            'obra_id' => $vacante->obra_id,
            'titulo' => 'Ayudante general',
            'cantidad_vacantes' => 1,
            'fecha_apertura' => '2026-11-04',
            'estado' => 'abierta',
        ]);

        Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'recibido',
            'fecha_postulacion' => now(),
        ]);
        $otra = Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $otraVacante->id,
            'estado' => 'recibido',
            'fecha_postulacion' => now(),
        ]);

        $this->assertSame($otraVacante->id, $otra->vacante_id);
    }

    public function test_vacante_validates_dates_and_quantity(): void
    {
        $user = $this->admin();
        [$vacante,] = $this->createVacanteAndCandidato();
        $payload = [
            'puesto_id' => $vacante->puesto_id,
            'departamento_id' => $vacante->departamento_id,
            'gerencia_id' => $vacante->gerencia_id,
            'obra_id' => $vacante->obra_id,
            'titulo' => 'Operador',
            'cantidad_vacantes' => 0,
            'fecha_apertura' => '2026-11-10',
            'fecha_cierre' => '2026-11-09',
            'estado' => 'abierta',
        ];

        $this->actingAs($user)->postJson('/api/vacantes', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cantidad_vacantes', 'fecha_cierre']);
    }

    public function test_candidate_crud_search_filters_and_postulation_filters(): void
    {
        $user = $this->admin();
        [$vacante, $candidato] = $this->createVacanteAndCandidato();

        $this->actingAs($user)->getJson('/api/candidatos?search=Ana')
            ->assertOk();

        $postulacion = Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'entrevista',
            'fecha_postulacion' => now(),
        ]);

        $this->actingAs($user)
            ->getJson('/api/postulaciones?vacante_id='.$vacante->id.'&estado=entrevista')
            ->assertOk()->assertJsonFragment(['id' => $postulacion->id]);

        $this->actingAs($user)->getJson('/api/vacantes?estado=abierta&gerencia_id='.$vacante->gerencia_id)
            ->assertOk()->assertJsonFragment(['id' => $vacante->id]);
    }

    public function test_postulation_api_rejects_duplicate_pair(): void
    {
        $user = $this->admin();
        [$vacante, $candidato] = $this->createVacanteAndCandidato();
        $payload = [
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'recibido',
            'fecha_postulacion' => '2026-11-04 10:00:00',
        ];

        $this->actingAs($user)->postJson('/api/postulaciones', $payload)->assertCreated();
        $this->actingAs($user)->postJson('/api/postulaciones', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['vacante_id']);
    }

    public function test_selected_postulation_does_not_create_worker_or_conversion_records(): void
    {
        $user = $this->admin();
        [$vacante, $candidato] = $this->createVacanteAndCandidato();
        $postulacion = Postulacion::create([
            'candidato_id' => $candidato->id,
            'vacante_id' => $vacante->id,
            'estado' => 'recibido',
            'fecha_postulacion' => now(),
        ]);

        $this->actingAs($user)->patchJson('/api/postulaciones/'.$postulacion->id, [
            'estado' => 'seleccionado',
        ])->assertOk();

        $this->assertDatabaseCount('trabajadors', 0);
        $this->assertDatabaseCount('contratos', 0);
        $this->assertDatabaseCount('historial_trabajadores', 0);
        $this->assertDatabaseHas('candidatos', ['id' => $candidato->id]);
    }

    public function test_reclutamiento_gerencia_opens_route_and_other_gerencia_is_forbidden(): void
    {
        $reclutamiento = Gerencia::where('nombre', 'Reclutamiento')->firstOrFail();
        $reclutamientoUser = $this->admin($reclutamiento);

        $this->actingAs($reclutamientoUser)->get('/reclutamiento')->assertOk();
        $this->actingAs($reclutamientoUser)->get('/inicio')->assertRedirect('/reclutamiento');

        $otra = Gerencia::create(['nombre' => 'Operaciones']);
        $this->actingAs($this->admin($otra))->get('/reclutamiento')->assertForbidden();
    }

    public function test_livewire_menu_respects_permissions(): void
    {
        $gerencia = Gerencia::where('nombre', 'Reclutamiento')->firstOrFail();
        $user = $this->user($gerencia);

        Livewire::actingAs($user)
            ->test(Inicio::class)
            ->assertSee('Inicio')
            ->assertSee('Trabajadores')
            ->assertSee('Catálogos')
            ->assertDontSee('Vacantes')
            ->assertDontSee('Candidatos')
            ->assertDontSee('Postulaciones')
            ->call('openSection', 'vacantes')
            ->assertStatus(404);
    }

    public function test_dashboard_uses_only_current_metrics_and_does_not_change_vacantes(): void
    {
        [$vacante] = $this->createVacanteAndCandidato();
        $vacantesBefore = Vacante::query()->count();

        Livewire::actingAs($this->admin())->test(Inicio::class)
            ->assertViewHas('metricas', function (array $metricas): bool {
                return array_keys($metricas) === [
                    'trabajadores',
                    'obras',
                    'departamentos',
                    'puestos',
                ]
                    && $metricas['trabajadores'] === Trabajador::query()->count()
                    && $metricas['obras'] === Obra::query()->count()
                    && $metricas['departamentos'] === Departamento::query()->count()
                    && $metricas['puestos'] === Puesto::query()->count();
            })
            ->assertSee('Trabajadores registrados')
            ->assertSee('Obras registradas')
            ->assertSee('Departamentos registrados')
            ->assertSee('Puestos registrados')
            ->assertDontSee('Vacantes')
            ->assertDontSee('Candidatos')
            ->assertDontSee('Postulaciones');

        $this->assertDatabaseHas('vacantes', ['id' => $vacante->id]);
        $this->assertSame($vacantesBefore, Vacante::query()->count());
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('vacantes'));
    }

    public function test_recruitment_admin_sees_registration_link_and_consulta_does_not(): void
    {
        $this->seed();

        Livewire::actingAs($this->admin())
            ->test(Inicio::class)
            ->assertSee('Registrar trabajador')
            ->assertSee(route('trabajadores.index', ['crear' => 1]));

        Livewire::actingAs($this->user())
            ->test(Inicio::class)
            ->assertDontSee('Registrar trabajador');
    }

    public function test_worker_directory_and_expediente_remain_available_from_reclutamiento(): void
    {
        $worker = Trabajador::factory()->create([
            'nt' => 'REC-WORKER-001',
            'nombre' => 'Trabajador Reclutamiento',
        ]);
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'trabajadores')
            ->assertSet('section', 'trabajadores')
            ->assertSee('Trabajador Reclutamiento')
            ->assertSee(route('trabajadores.expediente', $worker), false);

        $this->actingAs($admin)
            ->get(route('trabajadores.expediente', $worker))
            ->assertOk();
    }

    public function test_recruitment_authorization_controls_direct_wizard_access(): void
    {
        $this->seed();

        $admin = $this->admin();
        $this->actingAs($admin)
            ->get(route('trabajadores.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('Identificación');

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Trabajadores\Index::class)
            ->call('startNewWorker')
            ->assertSet('wizardOpen', true)
            ->assertSee('Identificación');

        $consulta = $this->user();
        $this->actingAs($consulta)
            ->get(route('trabajadores.index', ['crear' => 1]))
            ->assertForbidden();
    }

    public function test_catalogos_menu_requires_access_and_opens_for_catalog_viewers(): void
    {
        $denied = $this->userWithCatalogPermissions([
            'obras' => ['view' => false],
        ]);
        Livewire::actingAs($denied)->test(Inicio::class)
            ->assertDontSee('Catálogos');

        $viewer = $this->userWithCatalogPermissions([
            'obras' => ['view' => true],
        ]);

        Livewire::actingAs($viewer)->test(Inicio::class)
            ->assertSee('Catálogos')
            ->call('openSection', 'catalogos')
            ->assertSee('Catálogos de Reclutamiento');
    }

    public function test_catalog_cards_show_counts_from_the_global_models(): void
    {
        Obra::query()->create(['nombre' => 'Obra uno']);
        Obra::query()->create(['nombre' => 'Obra dos']);
        Departamento::query()->create(['nombre' => 'Departamento uno']);
        Puesto::query()->create(['nombre' => 'Puesto uno']);
        Puesto::query()->create(['nombre' => 'Puesto dos']);

        Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->assertViewHas('obrasCount', 2)
            ->assertViewHas('departamentosCount', 1)
            ->assertViewHas('puestosCount', 2);
    }

    public function test_user_without_create_permission_cannot_register_a_catalog(): void
    {
        $user = $this->userWithCatalogPermissions([
            'obras' => ['view' => true],
            'reclutamiento_vacantes' => ['view' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('obraNombre', 'Proyecto no autorizado')
            ->call('saveObra')
            ->assertForbidden();

        $this->assertDatabaseMissing('obras', ['nombre' => 'Proyecto no autorizado']);
    }

    public function test_create_only_permission_can_register_without_exposing_catalog_records(): void
    {
        $user = $this->userWithCatalogPermissions([
            'obras' => ['create' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->assertSee('Catálogos')
            ->call('openSection', 'catalogos')
            ->assertSee('Registrar obra')
            ->assertDontSee('Administrar existentes')
            ->set('obraNombre', 'Obra de alta sin lectura')
            ->call('saveObra')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('obras', ['nombre' => 'Obra de alta sin lectura']);
    }

    public function test_authorized_users_can_register_and_update_each_global_catalog(): void
    {
        $user = $this->userWithCatalogPermissions([
            'obras' => ['view' => true, 'create' => true, 'update' => true],
            'departamentos' => ['view' => true, 'create' => true, 'update' => true],
            'puestos' => ['view' => true, 'create' => true, 'update' => true],
        ]);

        $component = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('obraNombre', 'Proyecto Nueva Obra')
            ->call('saveObra')
            ->assertHasNoErrors()
            ->assertSee('Obra registrada correctamente.')
            ->set('departamentoNombre', 'Departamento nuevo')
            ->call('saveDepartamento')
            ->assertHasNoErrors()
            ->assertSee('Departamento registrado correctamente.')
            ->set('puestoNombre', 'Puesto nuevo')
            ->call('savePuesto')
            ->assertHasNoErrors()
            ->assertSee('Puesto registrado correctamente.');

        $obra = Obra::query()->where('nombre', 'Proyecto Nueva Obra')->sole();
        $departamento = Departamento::query()->where('nombre', 'Departamento nuevo')->sole();
        $puesto = Puesto::query()->where('nombre', 'Puesto nuevo')->sole();

        $component
            ->call('editObra', $obra->id)
            ->set('obraNombre', 'Proyecto actualizado')
            ->call('saveObra')
            ->assertHasNoErrors()
            ->assertSee('Obra actualizada correctamente.')
            ->call('editDepartamento', $departamento->id)
            ->set('departamentoNombre', 'Departamento actualizado')
            ->call('saveDepartamento')
            ->assertHasNoErrors()
            ->assertSee('Departamento actualizado correctamente.')
            ->call('editPuesto', $puesto->id)
            ->set('puestoNombre', 'Puesto actualizado')
            ->call('savePuesto')
            ->assertHasNoErrors()
            ->assertSee('Puesto actualizado correctamente.');

        $this->assertDatabaseHas('obras', ['id' => $obra->id, 'nombre' => 'Proyecto actualizado']);
        $this->assertDatabaseHas('departamentos', ['id' => $departamento->id, 'nombre' => 'Departamento actualizado']);
        $this->assertDatabaseHas('puestos', ['id' => $puesto->id, 'nombre' => 'Puesto actualizado']);
    }

    public function test_editing_catalogs_requires_update_permission(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra protegida']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento protegido']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto protegido']);
        $user = $this->userWithCatalogPermissions([
            'obras' => ['view' => true],
            'departamentos' => ['view' => true],
            'puestos' => ['view' => true],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->call('toggleCatalogAdmin', 'obras')
            ->assertDontSee('Editar')
            ->call('editObra', $obra->id)
            ->assertForbidden();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->call('editDepartamento', $departamento->id)
            ->assertForbidden();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->call('editPuesto', $puesto->id)
            ->assertForbidden();
    }

    public function test_catalogs_keep_request_name_validation_and_allow_existing_duplicate_names(): void
    {
        $user = $this->admin();
        $component = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('obraNombre', str_repeat('x', 51))
            ->call('saveObra')
            ->assertHasErrors(['obraNombre' => 'max']);

        $component
            ->set('obraNombre', 'Obra repetida')
            ->call('saveObra')
            ->set('obraNombre', 'Obra repetida')
            ->call('saveObra')
            ->set('departamentoNombre', 'Departamento repetido')
            ->call('saveDepartamento')
            ->set('departamentoNombre', 'Departamento repetido')
            ->call('saveDepartamento')
            ->set('puestoNombre', 'Puesto repetido')
            ->call('savePuesto')
            ->set('puestoNombre', 'Puesto repetido')
            ->call('savePuesto')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('obras', 2);
        $this->assertDatabaseCount('departamentos', 2);
        $this->assertDatabaseCount('puestos', 2);
    }

    public function test_catalogs_do_not_offer_gerencia_administration(): void
    {
        $gerenciasBefore = Gerencia::query()->count();

        Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->assertSee('Obras')
            ->assertSee('Departamentos')
            ->assertSee('Puestos')
            ->assertDontSee('Nombre de la nueva gerencia')
            ->assertDontSee('Registrar gerencia');

        $this->assertSame($gerenciasBefore, Gerencia::query()->count());
    }

    public function test_new_catalog_entries_remain_available_in_catalog_management(): void
    {
        $user = $this->admin();

        $component = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('obraNombre', 'Proyecto Nueva Obra')
            ->call('saveObra')
            ->set('departamentoNombre', 'Departamento de Vacante')
            ->call('saveDepartamento')
            ->set('puestoNombre', 'Puesto de Vacante')
            ->call('savePuesto');

        $component
            ->call('toggleCatalogAdmin', 'obras')
            ->call('toggleCatalogAdmin', 'departamentos')
            ->call('toggleCatalogAdmin', 'puestos')
            ->assertSee('Proyecto Nueva Obra')
            ->assertSee('Departamento de Vacante')
            ->assertSee('Puesto de Vacante');
    }

    public function test_catalog_searches_and_paginators_are_independent(): void
    {
        Obra::query()->create(['nombre' => 'Solo obra']);
        Departamento::query()->create(['nombre' => 'Solo departamento']);
        Puesto::query()->create(['nombre' => 'Solo puesto']);

        for ($number = 1; $number <= 11; $number++) {
            Obra::query()->create(['nombre' => 'Obra '.sprintf('%02d', $number)]);
            Departamento::query()->create(['nombre' => 'Departamento '.sprintf('%02d', $number)]);
            Puesto::query()->create(['nombre' => 'Puesto '.sprintf('%02d', $number)]);
        }

        $component = Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('showObras', true)
            ->set('showDepartamentos', true)
            ->set('showPuestos', true)
            ->call('nextPage', 'obrasCatalogPage')
            ->call('nextPage', 'departamentosCatalogPage')
            ->call('nextPage', 'puestosCatalogPage')
            ->assertSet('paginators.obrasCatalogPage', 2)
            ->assertSet('paginators.departamentosCatalogPage', 2)
            ->assertSet('paginators.puestosCatalogPage', 2)
            ->set('obraSearch', 'Solo obra')
            ->assertSet('paginators.obrasCatalogPage', 1)
            ->assertSet('paginators.departamentosCatalogPage', 2)
            ->assertSet('paginators.puestosCatalogPage', 2)
            ->assertViewHas('obrasCatalogo', fn ($items) => $items->total() === 1)
            ->assertViewHas('departamentosCatalogo', fn ($items) => $items->total() === 12)
            ->set('departamentoSearch', 'Solo departamento')
            ->assertSet('paginators.departamentosCatalogPage', 1)
            ->assertSet('paginators.puestosCatalogPage', 2)
            ->assertViewHas('departamentosCatalogo', fn ($items) => $items->total() === 1)
            ->set('puestoSearch', 'Solo puesto')
            ->assertSet('paginators.puestosCatalogPage', 1)
            ->assertViewHas('puestosCatalogo', fn ($items) => $items->total() === 1);
    }

    public function test_catalog_worker_counts_are_distinct_and_include_all_three_catalogs(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra con trabajadores']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento con trabajadores']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto con trabajadores']);

        $firstWorker = Trabajador::factory()->create();
        $secondWorker = Trabajador::factory()->create();

        $this->createHistory($firstWorker, $obra, $departamento, $puesto);
        $this->createHistory($firstWorker, $obra, $departamento, $puesto, [
            'fecha_inicio' => today()->subDays(2)->toDateString(),
        ]);
        $this->createHistory($secondWorker, $obra, $departamento, $puesto);

        Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('showObras', true)
            ->set('showDepartamentos', true)
            ->set('showPuestos', true)
            ->assertViewHas('obrasCatalogo', fn ($items) => (int) $items->first()->trabajadores_count === 2)
            ->assertViewHas('departamentosCatalogo', fn ($items) => (int) $items->first()->trabajadores_count === 2)
            ->assertViewHas('puestosCatalogo', fn ($items) => (int) $items->first()->trabajadores_count === 2);
    }

    public function test_catalog_workers_panel_uses_central_statuses_searches_and_opens_global_expediente(): void
    {
        $today = today();
        $obra = Obra::query()->create(['nombre' => 'Obra panel']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento panel']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto panel']);

        $activeWorker = Trabajador::factory()->create([
            'nt' => 'NT-ACTIVO-CAT',
            'nombre' => 'Trabajador Activo',
            'curp' => 'ACTI000000HDFXXX01',
        ]);
        $upcomingWorker = Trabajador::factory()->create([
            'nt' => 'NT-PROXIMO-CAT',
            'nombre' => 'Trabajador Proximo',
            'curp' => 'PROX000000HDFXXX01',
        ]);
        $expiredWorker = Trabajador::factory()->create([
            'nt' => 'NT-VENCIDO-CAT',
            'nombre' => 'Trabajador Vencido',
            'curp' => 'VENC000000HDFXXX01',
        ]);
        $inactiveWorker = Trabajador::factory()->create([
            'nt' => 'NT-INACTIVO-CAT',
            'nombre' => 'Trabajador Inactivo',
            'curp' => 'INAC000000HDFXXX01',
        ]);

        $this->createHistory($activeWorker, $obra, $departamento, $puesto, [
            'fecha_inicio' => $today->copy()->subDays(10)->toDateString(),
            'fecha_fin' => $today->copy()->addMonths(6)->toDateString(),
        ]);
        $this->createHistory($activeWorker, $obra, $departamento, $puesto, [
            'fecha_inicio' => $today->copy()->subDays(2)->toDateString(),
            'fecha_fin' => $today->copy()->addMonths(6)->toDateString(),
        ]);
        $this->createHistory($upcomingWorker, $obra, $departamento, $puesto, [
            'fecha_inicio' => $today->copy()->addDays(10)->toDateString(),
            'fecha_fin' => $today->copy()->addMonths(8)->toDateString(),
        ]);
        $this->createHistory($expiredWorker, $obra, $departamento, $puesto, [
            'fecha_inicio' => $today->copy()->subMonths(3)->toDateString(),
            'fecha_fin' => $today->copy()->subDay()->toDateString(),
        ]);
        $this->createHistory($inactiveWorker, $obra, $departamento, $puesto, [
            'fecha_inicio' => $today->copy()->subMonths(3)->toDateString(),
            'fecha_fin' => $today->copy()->addMonths(3)->toDateString(),
            'activo' => false,
        ]);

        $component = Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->call('showCatalogWorkers', 'puestos', $puesto->id)
            ->assertSee('NT-ACTIVO-CAT')
            ->assertDontSee('NT-PROXIMO-CAT')
            ->assertDontSee('NT-VENCIDO-CAT')
            ->assertDontSee('NT-INACTIVO-CAT')
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 1)
            ->assertSee(route('trabajadores.expediente', $activeWorker), false);

        $component->set('catalogWorkersStatus', 'proximos')
            ->assertSee('NT-PROXIMO-CAT')
            ->assertDontSee('NT-ACTIVO-CAT')
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 1);

        $component->set('catalogWorkersStatus', 'inactivos')
            ->assertSee('NT-VENCIDO-CAT')
            ->assertSee('NT-INACTIVO-CAT')
            ->assertDontSee('NT-ACTIVO-CAT')
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 2);

        $component->set('catalogWorkersStatus', 'todos')
            ->assertSee('NT-ACTIVO-CAT')
            ->assertSee('NT-PROXIMO-CAT')
            ->assertSee('NT-VENCIDO-CAT')
            ->assertSee('NT-INACTIVO-CAT')
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 4)
            ->set('catalogWorkersSearch', 'INAC000000HDFXXX01')
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 1)
            ->assertSee('NT-INACTIVO-CAT');
    }

    public function test_catalog_filters_and_worker_paginator_are_independent(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra filtrable']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento filtrable']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto filtrable']);
        $workers = [];

        for ($index = 1; $index <= 12; $index++) {
            $worker = Trabajador::factory()->create(['nt' => 'NT-PAG-CAT-'.sprintf('%02d', $index)]);
            $this->createHistory($worker, $obra, $departamento, $puesto);
            $workers[] = $worker;
        }

        Obra::query()->create(['nombre' => 'Obra inactiva', 'activo' => false]);

        $component = Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->set('showObras', true)
            ->assertViewHas('obrasCatalogo', fn ($items) => $items->total() === 1)
            ->set('obrasStatus', 'todos')
            ->assertViewHas('obrasCatalogo', fn ($items) => $items->total() === 2)
            ->call('showCatalogWorkers', 'obras', $obra->id)
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 12)
            ->call('nextPage', 'catalogWorkersPage')
            ->assertSet('paginators.catalogWorkersPage', 2)
            ->set('catalogWorkersSearch', $workers[11]->nt)
            ->assertSet('paginators.catalogWorkersPage', 1)
            ->assertViewHas('catalogWorkers', fn ($items) => $items->total() === 1)
            ->assertSee($workers[11]->nt);
    }

    public function test_catalog_panel_lists_workers_for_each_catalog_type_and_requires_worker_read_access(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra consultable']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento consultable']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto consultable']);
        $worker = Trabajador::factory()->create(['nt' => 'NT-EN-TRES-CATALOGOS']);
        $this->createHistory($worker, $obra, $departamento, $puesto);

        $component = Livewire::actingAs($this->admin())->test(Inicio::class)
            ->call('openSection', 'catalogos');

        foreach ([
            ['obras', $obra->id],
            ['departamentos', $departamento->id],
            ['puestos', $puesto->id],
        ] as [$type, $id]) {
            $component->call('showCatalogWorkers', $type, $id)
                ->assertSee('NT-EN-TRES-CATALOGOS')
                ->call('closeCatalogWorkers');
        }

        $viewer = $this->userWithCatalogPermissions([
            'obras' => ['view' => true],
        ]);

        Livewire::actingAs($viewer)->test(Inicio::class)
            ->call('openSection', 'catalogos')
            ->call('showCatalogWorkers', 'obras', $obra->id)
            ->assertForbidden();
    }

    public function test_unused_catalogs_can_be_physically_deleted(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra eliminable']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento eliminable']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto eliminable']);
        $component = Livewire::actingAs($this->admin())->test(Inicio::class);

        $component->call('deleteCatalog', 'obras', $obra->id)->assertHasNoErrors();
        $component->call('deleteCatalog', 'departamentos', $departamento->id)->assertHasNoErrors();
        $component->call('deleteCatalog', 'puestos', $puesto->id)->assertHasNoErrors();

        $this->assertDatabaseMissing('obras', ['id' => $obra->id]);
        $this->assertDatabaseMissing('departamentos', ['id' => $departamento->id]);
        $this->assertDatabaseMissing('puestos', ['id' => $puesto->id]);
    }

    public function test_catalogs_with_history_vacancies_or_equipment_are_not_deleted_and_can_be_deactivated(): void
    {
        $obra = Obra::query()->create(['nombre' => 'Obra relacionada']);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento relacionado']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto relacionado']);
        $worker = Trabajador::factory()->create();
        $history = $this->createHistory($worker, $obra, $departamento, $puesto);

        $vacante = Vacante::query()->create([
            'puesto_id' => $puesto->id,
            'departamento_id' => $departamento->id,
            'gerencia_id' => Gerencia::query()->where('nombre', 'Reclutamiento')->value('id'),
            'obra_id' => $obra->id,
            'titulo' => 'Vacante relacionada',
            'cantidad_vacantes' => 1,
            'fecha_apertura' => today()->toDateString(),
            'estado' => 'abierta',
        ]);
        $vacante->delete();

        EquipoElectronico::query()->create([
            'obra_id' => $obra->id,
            'act_ina' => 'Activo',
            'marca' => 'Marca',
            'modelo' => 'Modelo',
            'no_serie' => 'SERIE-CAT-1',
            'procesador' => 'Procesador',
            'color' => 'Negro',
            'hd' => '512GB',
            'ram' => '16GB',
            'os' => 'Sistema',
            'fecha_alta' => today()->toDateString(),
            'funcionalidad' => 'Funcional',
            'costos' => 1000,
            'tipo_dispositivo' => 'Computadora',
            'estatus' => 'Activo',
        ]);

        $user = $this->admin();
        foreach ([
            ['obras', $obra],
            ['departamentos', $departamento],
            ['puestos', $puesto],
        ] as [$type, $catalog]) {
            Livewire::actingAs($user)->test(Inicio::class)
                ->call('deleteCatalog', $type, $catalog->id)
                ->assertHasErrors(['catalogAction']);
        }

        $this->assertDatabaseHas('historial_trabajadores', ['id' => $history->id]);
        $this->assertDatabaseHas('trabajadors', ['id' => $worker->id]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('deactivateCatalog', 'puestos', $puesto->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('puestos', ['id' => $puesto->id, 'activo' => false]);
        $this->assertDatabaseHas('historial_trabajadores', ['id' => $history->id]);
        $this->assertDatabaseHas('trabajadors', ['id' => $worker->id]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('reactivateCatalog', 'puestos', $puesto->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('puestos', ['id' => $puesto->id, 'activo' => true]);
    }

    public function test_catalog_delete_and_reactivation_respect_their_policies(): void
    {
        $unusedObra = Obra::query()->create(['nombre' => 'Obra protegida']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto protegido']);
        $user = $this->userWithCatalogPermissions([
            'obras' => ['view' => true],
            'puestos' => ['view' => true, 'update' => false],
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('deleteCatalog', 'obras', $unusedObra->id)
            ->assertForbidden();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('reactivateCatalog', 'puestos', $puesto->id)
            ->assertForbidden();

        $this->assertDatabaseHas('obras', ['id' => $unusedObra->id]);
        $this->assertDatabaseHas('puestos', ['id' => $puesto->id, 'activo' => true]);
    }

    public function test_inactive_catalogs_are_excluded_from_new_assignments_but_preserved_for_history(): void
    {
        $activeObra = Obra::query()->create(['nombre' => 'Obra activa']);
        $inactiveObra = Obra::query()->create(['nombre' => 'Obra histórica', 'activo' => false]);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento activo']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto activo']);
        $gerencia = Gerencia::query()->where('nombre', 'Reclutamiento')->firstOrFail();
        $worker = Trabajador::factory()->create();
        $history = $this->createHistory($worker, $inactiveObra, $departamento, $puesto);
        $admin = $this->admin();
        $centralAdmin = User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()
                ->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR])
                ->id,
        ]);

        Livewire::actingAs($admin)->test(\App\Livewire\Trabajadores\Index::class)
            ->call('startNewWorker')
            ->assertViewHas('obras', fn ($items) => $items->modelKeys() === [$activeObra->id])
            ->assertViewHas('departamentos', fn ($items) => $items->modelKeys() === [$departamento->id])
            ->assertViewHas('puestos', fn ($items) => $items->modelKeys() === [$puesto->id]);

        $component = Livewire::actingAs($centralAdmin)->test(
            \App\Livewire\Trabajadores\HistorialLaboral::class,
            ['trabajador' => $worker]
        );

        $component->assertViewHas('obras', fn ($items) => $items->modelKeys() === [$activeObra->id])
            ->call('edit', $history->id)
            ->assertViewHas('obras', fn ($items) => $items->modelKeys() === [$activeObra->id, $inactiveObra->id])
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($centralAdmin)->test(
            \App\Livewire\Trabajadores\HistorialLaboral::class,
            ['trabajador' => Trabajador::factory()->create()]
        )
            ->set('form.gerencia_id', $gerencia->id)
            ->set('form.departamento_id', $departamento->id)
            ->set('form.obra_id', $inactiveObra->id)
            ->set('form.puesto_id', $puesto->id)
            ->set('form.fecha_inicio', today()->toDateString())
            ->set('form.salario_base', '18000.00')
            ->set('form.salario_diario', '600.00')
            ->set('form.registro_patronal', 'REG-NEW-002')
            ->set('form.activo', true)
            ->call('save')
            ->assertHasErrors(['form.obra_id']);

        $this->assertDatabaseHas('historial_trabajadores', ['id' => $history->id, 'obra_id' => $inactiveObra->id]);
    }

    private function createHistory(
        Trabajador $worker,
        Obra $obra,
        Departamento $departamento,
        Puesto $puesto,
        array $overrides = [],
    ): HistorialTrabajador {
        return HistorialTrabajador::query()->create(array_merge([
            'trabajador_id' => $worker->id,
            'departamento_id' => $departamento->id,
            'obra_id' => $obra->id,
            'puesto_id' => $puesto->id,
            'gerencia_id' => Gerencia::query()->where('nombre', 'Reclutamiento')->value('id'),
            'fecha_inicio' => today()->subDays(5)->toDateString(),
            'fecha_fin' => today()->addMonth()->toDateString(),
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-CAT-001',
            'activo' => true,
        ], $overrides));
    }

    private function admin(?Gerencia $gerencia = null): User
    {
        $tipo = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);
        $user = User::factory()->create([
            'gerencia_id' => ($gerencia ?? Gerencia::where('nombre', 'Reclutamiento')->firstOrFail())->id,
            'tipo_usuario_id' => $tipo->id,
        ]);

        foreach (array_keys(AccessControl::MODULES) as $module) {
            foreach (array_keys(AccessControl::ACTIONS) as $action) {
                $user->permissions()->create([
                    'module' => $module,
                    'action' => $action,
                    'allowed' => true,
                ]);
            }
        }
        return $user->fresh();
    }

    private function userWithCatalogPermissions(array $permissions): User
    {
        $user = $this->admin();

        foreach (AccessControl::MODULES as $module => $label) {
            foreach (AccessControl::ACTIONS as $action => $actionLabel) {
                $user->permissions()->where('module', $module)
                    ->where('action', $action)
                    ->update(['allowed' => false]);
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

    private function user(?Gerencia $gerencia = null): User
    {
        $tipo = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_CONSULTA]);
        return User::factory()->create([
            'gerencia_id' => ($gerencia ?? Gerencia::where('nombre', 'Reclutamiento')->firstOrFail())->id,
            'tipo_usuario_id' => $tipo->id,
        ]);
    }

    private function createVacanteAndCandidato(): array
    {
        $vacante = Vacante::create([
            'puesto_id' => Puesto::create(['nombre' => 'Operador'])->id,
            'departamento_id' => Departamento::create(['nombre' => 'Producción'])->id,
            'gerencia_id' => Gerencia::where('nombre', 'Reclutamiento')->firstOrFail()->id,
            'obra_id' => Obra::create(['nombre' => 'Obra Norte'])->id,
            'titulo' => 'Operador general',
            'cantidad_vacantes' => 2,
            'fecha_apertura' => '2026-11-04',
            'estado' => 'abierta',
        ]);

        $candidato = Candidato::create([
            'nombre' => 'Ana',
            'apellido_paterno' => 'Perez',
            'apellido_materno' => 'Lopez',
            'sexo' => 'mujer',
            'curp' => 'PELA000000HDFRXX00',
            'correo' => 'ana@example.com',
        ]);

        return [$vacante, $candidato];
    }
}
