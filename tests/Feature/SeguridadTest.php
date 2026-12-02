<?php

namespace Tests\Feature;

use App\Livewire\Seguridad\Inicio;
use App\Livewire\Trabajadores\Expediente;
use App\Models\Departamento;
use App\Models\DatosEppTr;
use App\Models\EquipoSeguridad;
use App\Models\EppAsignado;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\InventarioEpp;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_seguridad(): void
    {
        $this->get('/seguridad')->assertRedirect('/login');
    }

    public function test_only_users_in_seguridad_gerencia_can_open_the_panel(): void
    {
        $safetyUser = $this->user();
        $systemsUser = $this->user(User::TIPO_ADMINISTRADOR, 'Sistemas');

        $this->actingAs($safetyUser)
            ->get('/seguridad')
            ->assertOk()
            ->assertDontSee('No tienes acceso al módulo de Seguridad.');
        Livewire::actingAs($safetyUser)->test(Inicio::class)
            ->assertSee('Seguridad')
            ->assertDontSee('No tienes acceso al módulo de Seguridad.');
        $this->actingAs($systemsUser)->get('/seguridad')->assertForbidden();
    }

    public function test_inicio_redirects_seguridad_gerencia_to_its_panel(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->get('/inicio')
            ->assertRedirect(route('seguridad.inicio'));
    }

    public function test_security_warns_of_current_incapacity_without_changing_laboral_status(): void
    {
        $worker = $this->workerWithHistory(['nt' => 'NT-SEG-INCAP-01'], [
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $history = $worker->historialLaboral()->firstOrFail();
        $worker->incapacidades()->create([
            'tipo' => 'Información médica no autorizada',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->toDateString(),
        ]);

        Livewire::actingAs($this->user())->test(Inicio::class)
            ->call('openSection', 'activos')
            ->assertSee('Trabajador con incapacidad vigente.')
            ->assertSee('Incapacitado')
            ->assertDontSee('Información médica no autorizada');

        $this->assertTrue($history->fresh()->activo);
    }

    public function test_gerencia_rename_preserves_existing_id_and_seeders_do_not_create_a_duplicate(): void
    {
        $legacyGerencia = Gerencia::query()->create(['nombre' => 'Seguridad e Higiene']);
        $user = User::factory()->create([
            'gerencia_id' => $legacyGerencia->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate([
                'nombre' => User::TIPO_ADMINISTRADOR,
            ])->id,
        ]);
        $migration = require database_path(
            'migrations/2026_11_24_000000_rename_seguridad_e_higiene_gerencia.php',
        );

        $migration->up();

        $this->assertDatabaseHas('gerencias', [
            'id' => $legacyGerencia->id,
            'nombre' => 'Seguridad',
        ]);
        $this->assertSame($legacyGerencia->id, $user->fresh()->gerencia_id);

        (new \Database\Seeders\GerenciaSeeder())->run();

        $this->assertSame(1, Gerencia::query()->where('nombre', 'Seguridad')->count());
        $this->actingAs($user)->get('/inicio')->assertRedirect(route('seguridad.inicio'));
        Livewire::actingAs($user)->test(Inicio::class)
            ->assertSee('Seguridad')
            ->assertDontSee('Seguridad e Higiene');

        $migration->down();

        $this->assertDatabaseHas('gerencias', [
            'id' => $legacyGerencia->id,
            'nombre' => 'Seguridad e Higiene',
        ]);
        $this->assertSame($legacyGerencia->id, $user->fresh()->gerencia_id);
    }

    public function test_epp_worker_search_uses_vigente_history_for_eligibility(): void
    {
        $today = today();
        $eligibleWorker = $this->workerWithHistory([
            'nt' => 'NT-EPP-VIGENTE',
            'nombre' => 'Jesús Alfredo',
            'apellido_paterno' => 'Grijalva',
            'apellido_materno' => 'López',
        ], [
            'fecha_inicio' => $today->copy()->subDays(10)->toDateString(),
            'fecha_fin' => $today->copy()->addDays(30)->toDateString(),
            'activo' => true,
        ]);
        $expiredWorker = $this->workerWithHistory([
            'nt' => 'NT-EPP-VENCIDO',
            'nombre' => 'Elena',
            'apellido_paterno' => 'Vencida',
        ], [
            'fecha_inicio' => $today->copy()->subDays(30)->toDateString(),
            'fecha_fin' => $today->copy()->subDay()->toDateString(),
            'activo' => true,
        ]);
        $inactiveWorker = $this->workerWithHistory([
            'nt' => 'NT-EPP-BAJA',
            'nombre' => 'Iván',
            'apellido_paterno' => 'Baja',
        ], [
            'fecha_inicio' => $today->copy()->subDays(10)->toDateString(),
            'fecha_fin' => $today->copy()->addDays(30)->toDateString(),
            'activo' => false,
        ]);
        $futureWorker = $this->workerWithHistory([
            'nt' => 'NT-EPP-FUTURO',
            'nombre' => 'Fabiola',
            'apellido_paterno' => 'Próxima',
        ], [
            'fecha_inicio' => $today->copy()->addDay()->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]);

        $component = Livewire::actingAs($this->user(User::TIPO_ADMINISTRADOR))
            ->test(Inicio::class)
            ->call('openSection', 'epp')
            ->call('beginAssignment')
            ->set('workerSearch', 'NT-EPP-VIGENTE')
            ->assertSee('Jesús Alfredo')
            ->assertSee('NT-EPP-VIGENTE')
            ->assertDontSee('NT-EPP-VENCIDO')
            ->assertDontSee('NT-EPP-BAJA')
            ->assertDontSee('NT-EPP-FUTURO');

        $component->set('workerSearch', 'Grijalva')
            ->assertSee('Jesús Alfredo')
            ->call('selectAssignmentWorker', $eligibleWorker->id)
            ->assertSet('assignmentWorkerId', $eligibleWorker->id);

        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => $today->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => null,
            'existencia' => 1,
        ]);
        $component->set('assignmentWorkerId', $futureWorker->id)
            ->set('assignmentEquipmentId', $equipment->id)
            ->call('saveAssignment')
            ->assertHasErrors('assignmentWorkerId');

        $this->assertTrue($eligibleWorker->historialLaboral()->firstOrFail()->estaVigente());
        $this->assertTrue($expiredWorker->historialLaboral()->firstOrFail()->estaVencido());
        $this->assertFalse($inactiveWorker->historialLaboral()->firstOrFail()->estaVigente());
        $this->assertSame('Próximo', $futureWorker->historialLaboral()->firstOrFail()->estado_vigencia);
    }

    public function test_admin_can_assign_existing_epp_once_and_expediente_uses_the_same_assignment(): void
    {
        $today = today();
        $worker = $this->workerWithHistory([
            'nt' => 'NT-EPP-REGISTRO',
            'nombre' => 'Edu EPP',
            'apellido_paterno' => 'Asignado',
        ], [
            'fecha_inicio' => $today->copy()->subDay()->toDateString(),
            'fecha_fin' => $today->copy()->addMonth()->toDateString(),
            'activo' => true,
        ]);
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => $today->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => null,
            'existencia' => 1,
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);
        $workerCount = Trabajador::query()->count();
        $equipmentCount = EquipoSeguridad::query()->count();

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'epp')
            ->call('beginAssignment')
            ->set('assignmentWorkerId', $worker->id)
            ->set('assignmentEquipmentId', $equipment->id)
            ->call('saveAssignment')
            ->assertHasNoErrors()
            ->assertSet('eppTab', 'asignaciones')
            ->assertSee('Edu EPP')
            ->assertSee('Casco')
            ->assertSee('Abrir expediente');

        $assignment = EppAsignado::query()->sole();
        $this->assertSame($worker->id, $assignment->trabajador_id);
        $this->assertSame($equipment->id, $assignment->equipo_epp_id);
        $this->assertSame($inventory->id, $assignment->inventario_epp_id);
        $this->assertSame(0, $inventory->fresh()->existencia);
        $this->assertNotNull($assignment->created_at);
        $this->assertSame($workerCount, Trabajador::query()->count());
        $this->assertSame($equipmentCount, EquipoSeguridad::query()->count());

        Livewire::actingAs($admin)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('Casco')
            ->assertSee('Fecha de entrega')
            ->assertSee($worker->nt);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'epp')
            ->call('beginAssignment')
            ->set('assignmentWorkerId', $worker->id)
            ->set('assignmentEquipmentId', $equipment->id)
            ->call('saveAssignment')
            ->assertHasErrors('assignmentInventoryId');

        $this->assertSame(1, EppAsignado::query()->count());
        $this->actingAs($admin)->postJson('/api/epp-asignados', [
            'trabajador_id' => $worker->id,
            'equipo_epp_id' => $equipment->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('inventario_epp_id');
        $this->assertSame(1, EppAsignado::query()->count());
    }

    public function test_worker_size_profile_is_updated_once_and_suggests_inventory_variant(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-EPP-TALLA',
            'nombre' => 'Tania Talla',
        ], [
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_fin' => today()->addMonth()->toDateString(),
            'activo' => true,
        ]);
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Bota',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'zapatos',
        ]);
        $differentSize = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '26',
            'existencia' => 1,
        ]);
        $suggestedSize = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '27',
            'existencia' => 2,
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openEppTab', 'tallas')
            ->call('selectSizeWorker', $worker->id)
            ->set('sizeForm.talla_zapatos', '27')
            ->set('sizeForm.talla_camisa', 'M')
            ->call('saveWorkerSizes')
            ->set('sizeForm.talla_zapatos', '28')
            ->call('saveWorkerSizes')
            ->set('sizeForm.talla_zapatos', '27')
            ->call('saveWorkerSizes');

        $profile = DatosEppTr::query()->where('trabajador_id', $worker->id)->sole();
        $this->assertSame('27', $profile->talla_zapatos);
        $this->assertSame('M', $profile->talla_camisa);

        $component = Livewire::actingAs($admin)->test(Inicio::class)
            ->call('beginAssignment')
            ->call('selectAssignmentWorker', $worker->id)
            ->set('assignmentEquipmentId', $equipment->id)
            ->assertSet('assignmentInventoryId', $suggestedSize->id);

        $component->set('assignmentInventoryId', $differentSize->id)
            ->call('saveAssignment')
            ->assertHasNoErrors();

        $this->assertSame(0, $differentSize->fresh()->existencia);
        $this->assertSame(2, $suggestedSize->fresh()->existencia);
        $this->assertSame('27', $profile->fresh()->talla_zapatos);
        $this->assertSame(1, DatosEppTr::query()->where('trabajador_id', $worker->id)->count());
    }

    public function test_admin_can_create_catalog_inventory_and_assign_from_the_shared_stock(): void
    {
        $worker = $this->workerWithHistory([], [
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_fin' => today()->addMonth()->toDateString(),
            'activo' => true,
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);

        $component = Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openEppTab', 'catalogo')
            ->call('beginCatalogEntry')
            ->set('catalogForm.tipo_epp', 'Lentes')
            ->set('catalogForm.talla_zapatos', '27')
            ->set('catalogForm.talla_overol', 'M')
            ->set('catalogForm.talla_camisa', 'M')
            ->set('catalogForm.talla_pantalon', '32')
            ->set('catalogForm.talla_chaleco', 'M')
            ->set('catalogForm.fecha', today()->toDateString())
            ->set('catalogForm.talla_requerida', 'ninguna')
            ->call('saveCatalogEntry')
            ->assertHasNoErrors();

        $equipment = EquipoSeguridad::query()->where('tipo_epp', 'Lentes')->sole();
        $component->call('openEppTab', 'inventario')
            ->call('beginInventoryRecord')
            ->set('inventoryForm.equipo_seguridad_id', (string) $equipment->id)
            ->set('inventoryForm.talla', '')
            ->set('inventoryForm.existencia', '2')
            ->call('saveInventoryRecord')
            ->assertHasNoErrors();

        $inventory = InventarioEpp::query()->where('equipo_seguridad_id', $equipment->id)->sole();
        $component->call('beginAssignment')
            ->call('selectAssignmentWorker', $worker->id)
            ->set('assignmentEquipmentId', $equipment->id)
            ->assertSet('assignmentInventoryId', $inventory->id)
            ->call('saveAssignment')
            ->assertHasNoErrors();

        $this->assertSame(1, $inventory->fresh()->existencia);
        $this->assertSame(1, EppAsignado::query()->where('trabajador_id', $worker->id)->count());
    }

    public function test_out_of_stock_epp_is_rejected_without_creating_an_assignment(): void
    {
        $worker = $this->workerWithHistory([], [
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_fin' => today()->addMonth()->toDateString(),
            'activo' => true,
        ]);
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Lentes',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => null,
            'existencia' => 0,
        ]);

        Livewire::actingAs($this->user(User::TIPO_ADMINISTRADOR))->test(Inicio::class)
            ->call('beginAssignment')
            ->set('assignmentWorkerId', $worker->id)
            ->set('assignmentEquipmentId', $equipment->id)
            ->set('assignmentInventoryId', $inventory->id)
            ->call('saveAssignment')
            ->assertHasErrors('assignmentInventoryId');

        $this->assertSame(0, $inventory->fresh()->existencia);
        $this->assertSame(0, EppAsignado::query()->count());
    }

    public function test_inventory_without_assignments_can_be_deleted_and_the_list_updates_immediately(): void
    {
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Bota temporal',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'zapatos',
        ]);
        $inventoryToKeep = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '27',
            'existencia' => 4,
        ]);
        $inventoryToDelete = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '28',
            'existencia' => 10,
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openEppTab', 'inventario')
            ->assertSee('27')
            ->assertSee('28')
            ->assertSee('Eliminar')
            ->assertSee('¿Eliminar esta variante del inventario?')
            ->call('deleteInventory', $inventoryToDelete->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('inventario_epps', ['id' => $inventoryToDelete->id]);
        $this->assertDatabaseHas('inventario_epps', [
            'id' => $inventoryToKeep->id,
            'existencia' => 4,
        ]);
        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openEppTab', 'inventario')
            ->assertSee('27')
            ->assertDontSee('28');
    }

    public function test_inventory_with_assignment_history_cannot_be_deleted(): void
    {
        $worker = Trabajador::factory()->create();
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Bota historial',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'zapatos',
        ]);
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '28',
            'existencia' => 4,
        ]);
        $assignment = EppAsignado::query()->create([
            'trabajador_id' => $worker->id,
            'equipo_epp_id' => $equipment->id,
            'inventario_epp_id' => $inventory->id,
        ]);

        Livewire::actingAs($this->user(User::TIPO_ADMINISTRADOR))->test(Inicio::class)
            ->call('deleteInventory', $inventory->id)
            ->assertSee('No se puede eliminar esta variante porque tiene asignaciones registradas.');

        $this->assertDatabaseHas('inventario_epps', ['id' => $inventory->id, 'existencia' => 4]);
        $this->assertDatabaseHas('epp_asignados', [
            'id' => $assignment->id,
            'inventario_epp_id' => $inventory->id,
        ]);
    }

    public function test_unused_catalog_epp_can_be_deleted_and_catalog_has_no_active_toggle(): void
    {
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco especial',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openEppTab', 'catalogo')
            ->assertSee('Editar')
            ->assertSee('Eliminar')
            ->assertDontSee('Activar')
            ->assertDontSee('Desactivar')
            ->call('deleteEquipment', $equipment->id)
            ->assertSee('EPP eliminado correctamente.')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('equipos_seguridad', ['id' => $equipment->id]);
    }

    public function test_catalog_epp_with_inventory_or_assignments_cannot_be_deleted(): void
    {
        $worker = Trabajador::factory()->create();
        $withInventory = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Bota inventario',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'zapatos',
        ]);
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $withInventory->id,
            'talla' => '28',
            'existencia' => 10,
        ]);
        $withAssignment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco historial',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        $assignment = EppAsignado::query()->create([
            'trabajador_id' => $worker->id,
            'equipo_epp_id' => $withAssignment->id,
            'inventario_epp_id' => null,
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('deleteEquipment', $withInventory->id)
            ->assertSee('No se puede eliminar este EPP porque tiene inventario registrado.');

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('deleteEquipment', $withAssignment->id)
            ->assertSee('No se puede eliminar este EPP porque forma parte del historial de asignaciones.');

        $this->assertDatabaseHas('equipos_seguridad', ['id' => $withInventory->id]);
        $this->assertDatabaseHas('inventario_epps', ['id' => $inventory->id, 'existencia' => 10]);
        $this->assertDatabaseHas('equipos_seguridad', ['id' => $withAssignment->id]);
        $this->assertDatabaseHas('epp_asignados', ['id' => $assignment->id]);
        $this->assertDatabaseHas('trabajadors', ['id' => $worker->id]);

        Livewire::actingAs($admin)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('Casco historial');
    }

    public function test_consulta_cannot_delete_inventory_or_catalog_epp(): void
    {
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco consulta',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => null,
            'existencia' => 2,
        ]);
        $consulta = $this->user(User::TIPO_CONSULTA);

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('openEppTab', 'inventario')
            ->assertDontSee('Eliminar')
            ->call('deleteInventory', $inventory->id)
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('openEppTab', 'catalogo')
            ->assertDontSee('Eliminar')
            ->assertDontSee('Activar')
            ->assertDontSee('Desactivar')
            ->call('deleteEquipment', $equipment->id)
            ->assertForbidden();

        $this->assertDatabaseHas('inventario_epps', ['id' => $inventory->id]);
        $this->assertDatabaseHas('equipos_seguridad', ['id' => $equipment->id]);
    }

    public function test_epp_assignments_are_immutable_and_consulta_cannot_write_epp(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-EPP-EDIT',
            'nombre' => 'Emma Editar',
        ], [
            'fecha_inicio' => today()->copy()->subDay()->toDateString(),
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $firstEquipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => today()->toDateString(),
            'talla_requerida' => 'ninguna',
        ]);
        $assignment = EppAsignado::query()->create([
            'trabajador_id' => $worker->id,
            'equipo_epp_id' => $firstEquipment->id,
        ]);
        $admin = $this->user(User::TIPO_ADMINISTRADOR);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editAssignment', $assignment->id)
            ->assertForbidden();

        $this->assertSame(1, EppAsignado::query()->count());
        $this->assertSame($firstEquipment->id, $assignment->fresh()->equipo_epp_id);

        $consulta = $this->user(User::TIPO_CONSULTA);
        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('beginAssignment')
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('editAssignment', $assignment->id)
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('saveAssignment')
            ->assertForbidden();

        $this->actingAs($admin)->patchJson("/api/epp-asignados/{$assignment->id}", [
            'equipo_epp_id' => $firstEquipment->id,
        ])->assertForbidden();
        $this->actingAs($admin)->deleteJson("/api/epp-asignados/{$assignment->id}")
            ->assertForbidden();
        $this->assertDatabaseHas('epp_asignados', ['id' => $assignment->id]);

        DatosEppTr::query()->create([
            'trabajador_id' => $worker->id,
            'talla_camisa' => 'M',
        ]);
        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('selectSizeWorker', $worker->id)
            ->assertForbidden();
    }

    public function test_active_and_terminated_lists_use_each_workers_latest_effective_history(): void
    {
        $futureEnd = today()->addMonths(6)->toDateString();
        $activeWorker = $this->workerWithHistory([
            'nt' => 'NT-ACTIVE-01',
            'nombre' => 'Ana Activa',
        ], [
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
            'activo' => false,
        ]);
        $activeHistory = $activeWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => $futureEnd,
            'activo' => true,
        ]));

        $terminatedWorker = $this->workerWithHistory([
            'nt' => 'NT-BAJA-01',
            'nombre' => 'Beto Baja',
        ], [
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $previousActiveHistory = $terminatedWorker->historialLaboral()->firstOrFail();
        $terminatedHistory = $terminatedWorker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => '2026-02-01',
            'fecha_fin' => '2026-06-30',
            'activo' => true,
        ]));

        $user = $this->user();

        $activeList = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'activos')
            ->assertSee('Ana Activa')
            ->assertDontSee('Beto Baja');

        $this->assertTrue($activeHistory->activo);
        $this->assertSame($futureEnd, $activeHistory->fecha_fin->toDateString());
        $activeList->assertViewHas('activeWorkers', function ($activeWorkers) use ($activeHistory, $futureEnd): bool {
            return $activeWorkers->total() === 1
                && $activeWorkers->items()[0]->id === $activeHistory->id
                && $activeWorkers->items()[0]->activo === true
                && $activeWorkers->items()[0]->fecha_fin?->toDateString() === $futureEnd;
        });

        $terminatedList = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->assertSee('Beto Baja')
            ->assertDontSee('Ana Activa');

        $this->assertTrue($previousActiveHistory->activo);
        $this->assertNull($previousActiveHistory->fecha_fin);
        $this->assertNotNull($terminatedHistory->fecha_fin);
        $terminatedList->assertViewHas('terminatedWorkers', function ($terminatedWorkers) use ($terminatedHistory): bool {
            return $terminatedWorkers->total() === 1
                && $terminatedWorkers->items()[0]->id === $terminatedHistory->id
                && $terminatedWorkers->items()[0]->fecha_fin !== null;
        });
    }

    public function test_latest_history_with_end_date_is_not_treated_as_active_even_if_active_flag_is_true(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-CONFLICT-01',
            'nombre' => 'Ceci Historial',
        ], [
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-03-01',
            'activo' => true,
        ]);
        $user = $this->user();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'activos')
            ->assertDontSee('Ceci Historial');

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'bajas')
            ->assertSee('Ceci Historial');

        $this->assertNotSoftDeleted('trabajadors', ['id' => $worker->id]);
    }

    public function test_active_search_matches_name_nt_nss_curp_and_obra(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-SEARCH-01',
            'nombre' => 'Nora Buscar',
            'nss' => '12345678901',
            'curp' => 'CURPSEARCH00000001',
        ], [
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Busqueda Norte'])->id,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $user = $this->user();
        $component = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'activos');

        foreach ([
            'Nora Buscar',
            'NT-SEARCH-01',
            '12345678901',
            'CURPSEARCH00000001',
            'Obra Busqueda Norte',
        ] as $term) {
            $component->set('search', $term)
                ->assertSee($worker->nt);
        }
    }

    public function test_active_and_terminated_pagination_are_independent(): void
    {
        for ($number = 1; $number <= 12; $number++) {
            $this->workerWithHistory([
                'nt' => sprintf('NT-A-%03d', $number),
            ], [
                'fecha_inicio' => '2026-01-01',
                'fecha_fin' => null,
                'activo' => true,
            ]);
            $this->workerWithHistory([
                'nt' => sprintf('NT-T-%03d', $number),
            ], [
                'fecha_inicio' => '2025-01-01',
                'fecha_fin' => '2025-12-31',
                'activo' => false,
            ]);
        }

        $component = Livewire::actingAs($this->user())->test(Inicio::class)
            ->set('perPage', 10)
            ->call('openSection', 'activos')
            ->call('nextPage', 'activePage')
            ->assertSet('paginators.activePage', 2)
            ->call('openSection', 'bajas')
            ->assertSet('paginators.terminatedPage', 1)
            ->call('nextPage', 'terminatedPage')
            ->assertSet('paginators.activePage', 1)
            ->assertSet('paginators.terminatedPage', 2);
    }

    public function test_expediente_link_and_route_respect_worker_policy(): void
    {
        $worker = $this->workerWithHistory([
            'nt' => 'NT-POLICY-01',
            'nombre' => 'Pablo Policy',
        ], [
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $user = $this->user(User::TIPO_CONSULTA, 'Seguridad', [
            'trabajadores' => ['view' => false],
        ]);

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', $worker))
            ->assertForbidden();

        $this->actingAs($user)->get('/seguridad')
            ->assertOk()
            ->assertDontSee('Activos')
            ->assertDontSee('Bajas');
    }

    public function test_epp_menu_and_api_obey_existing_policies(): void
    {
        $consulta = $this->user(User::TIPO_CONSULTA, 'Seguridad', [
            'epp_asignados' => ['view' => false],
        ]);
        Livewire::actingAs($consulta)->test(Inicio::class)
            ->assertViewHas('eppAssignmentCount', null);
        $this->actingAs($consulta)->getJson('/api/epp-asignados')->assertForbidden();

        $admin = $this->user(User::TIPO_ADMINISTRADOR);
        $worker = $this->workerWithHistory([
            'nt' => 'NT-EPP-01',
            'nombre' => 'Edu EPP',
        ], [
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'activo' => true,
        ]);
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => '2026-01-15',
            'talla_requerida' => 'zapatos',
        ]);
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '27',
            'existencia' => 1,
        ]);
        EppAsignado::query()->create([
            'trabajador_id' => $worker->id,
            'equipo_epp_id' => $equipment->id,
            'inventario_epp_id' => $inventory->id,
        ]);

        $this->actingAs($admin)->get('/seguridad')
            ->assertOk()
            ->assertSee('EPP');

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'epp')
            ->assertSee('Edu EPP')
            ->assertSee('Casco')
            ->assertSee('27');
    }

    public function test_existing_panel_redirects_remain_unchanged(): void
    {
        foreach ([
            'Sistemas' => '/sistemas',
            'Psicología' => '/psicologia',
            'Reclutamiento' => '/reclutamiento',
        ] as $gerencia => $path) {
            $this->actingAs($this->user(User::TIPO_CONSULTA, $gerencia))
                ->get('/inicio')
                ->assertRedirect($path);
        }
    }

    private function user(
        string $roleName = User::TIPO_CONSULTA,
        string $gerenciaName = 'Seguridad',
        array $overrides = [],
    ): User {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);
        $role = TipoUsuarioCh::query()->firstOrCreate(['nombre' => $roleName]);
        $user = User::factory()->create([
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);

        foreach ($overrides as $module => $actions) {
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

    private function workerWithHistory(array $workerAttributes = [], array $historyAttributes = []): Trabajador
    {
        $worker = Trabajador::factory()->create($workerAttributes);
        $worker->historialLaboral()->create($this->historyData($historyAttributes));

        return $worker;
    }

    private function historyData(array $overrides = []): array
    {
        return array_merge([
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Operaciones'])->id,
            'obra_id' => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Seguridad'])->id,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-001',
            'activo' => true,
            'correo_laboral' => null,
        ], $overrides);
    }
}
