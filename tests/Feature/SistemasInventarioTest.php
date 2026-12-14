<?php

namespace Tests\Feature;

use App\Livewire\Sistemas\Inicio;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\TipoSangre;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SistemasInventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_incapacity_warning_does_not_block_equipment_assignment(): void
    {
        $this->seed();
        $user = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $obra = Obra::query()->create(['nombre' => 'Obra Incapacidad Sistemas']);
        $worker = $this->createWorker(['nt' => 'NT-SYS-INCAP-01']);
        HistorialTrabajador::query()->create([
            'trabajador_id' => $worker->id,
            'departamento_id' => Departamento::query()->firstOrCreate(['nombre' => 'Sistemas Dept'])->id,
            'obra_id' => $obra->id,
            'puesto_id' => Puesto::query()->firstOrCreate(['nombre' => 'Técnico'])->id,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas'])->id,
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-SYS-001',
            'activo' => true,
        ]);
        $worker->incapacidades()->create([
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(2)->toDateString(),
        ]);

        $this->equipmentForm($user, $obra)->call('saveEquipo')->assertHasNoErrors();
        $equipment = EquipoElectronico::query()->sole();

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'asignar-equipo')
            ->set('trabajador_id', $worker->id)
            ->assertSee('El trabajador tiene una incapacidad vigente.')
            ->set('equipo_electronico_id', $equipment->id)
            ->set('asignacion_fecha_alta', today()->toDateString())
            ->call('saveAsignacion')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('equipos_asignados', 1);
        $this->assertDatabaseCount('incapacidades', 1);
    }

    public function test_new_equipment_is_stored_once_with_a_public_relative_photo_path_and_can_be_assigned(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $obra = Obra::query()->create(['nombre' => 'Obra Norte']);
        $trabajador = $this->createWorker([
            'nombre' => 'María',
            'apellido_paterno' => 'López',
            'apellido_materno' => 'García',
        ]);

        // El trabajador debe tener historial laboral vigente para poder recibir equipo.
        HistorialTrabajador::query()->create([
            'trabajador_id'    => $trabajador->id,
            'departamento_id'  => Departamento::query()->firstOrCreate(['nombre' => 'Sistemas Dept'])->id,
            'obra_id'          => $obra->id,
            'puesto_id'        => Puesto::query()->firstOrCreate(['nombre' => 'Técnico'])->id,
            'gerencia_id'      => Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas'])->id,
            'fecha_inicio'     => today()->subMonth()->toDateString(),
            'fecha_fin'        => null,
            'salario_base'     => '18000.00',
            'salario_diario'   => '600.00',
            'registro_patronal' => 'REG-SYS-FOTO',
            'activo'           => true,
        ]);

        $this->equipmentForm($admin, $obra)
            ->assertDontSee('wire:model="funcionalidad"', false)
            ->assertDontSee('wire:model="estatus"', false)
            ->set('foto', $this->pngUpload('laptop.png'))
            ->call('saveEquipo')
            ->assertHasNoErrors()
            ->assertSet('equipoId', null)
            ->assertSet('marca', '')
            ->assertSet('foto', null)
            ->assertSet('fotoActual', null)
            ->assertSee(asset('storage/' . EquipoElectronico::query()->sole()->foto), false);

        $equipo = EquipoElectronico::query()->sole();

        $this->assertSame('Obra Norte', $equipo->obra->nombre);
        $this->assertStringStartsWith('equipos/fotos/', $equipo->foto);
        $this->assertStringNotContainsString('://', $equipo->foto);
        Storage::disk('public')->assertExists($equipo->foto);
        $this->assertDatabaseCount('equipos_electronicos', 1);
        $this->assertDatabaseCount('equipos_asignados', 0);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'asignar-equipo')
            ->set('equipo_electronico_id', $equipo->id)
            ->set('trabajador_id', $trabajador->id)
            ->set('asignacion_fecha_alta', '2026-11-23')
            ->call('saveAsignacion')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('equipos_electronicos', 1);
        $this->assertDatabaseCount('equipos_asignados', 1);
        $this->assertSame(
            $trabajador->id,
            EquipoAsignado::query()->sole()->trabajador_id
        );

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->call('viewEquipoDetails', $equipo->id)
            ->assertDontSee('Funcionalidad')
            ->assertDontSee('Estatus')
            ->assertSee('Número de serie')
            ->assertSee('Obra Norte')
            ->assertSee('María')
            ->assertSee('López')
            ->assertSee('Activo')
            ->assertDontSee('Funcionalidad')
            ->assertDontSee('Estatus')
            ->assertSee(asset('storage/' . $equipo->foto), false);
    }

    public function test_canceling_equipment_edit_clears_form_without_changing_equipment_or_removing_photo(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $obra = Obra::query()->create(['nombre' => 'Obra cancelación']);
        $photoPath = 'equipos/fotos/equipo-existente.jpg';
        Storage::disk('public')->put($photoPath, 'existing photo');
        $equipo = EquipoElectronico::query()->create(
            $this->equipmentData($obra, $photoPath)
        );

        $component = Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $equipo->id)
            ->assertSet('equipoId', $equipo->id)
            ->assertSet('marca', 'CAVI')
            ->assertSet('fotoActual', $photoPath)
            ->set('marca', '')
            ->call('updateEquipo')
            ->assertHasErrors(['marca'])
            ->set('marca', 'Cambio no guardado')
            ->set('foto', $this->pngUpload('temporal.png'))
            ->call('openSection', 'inventario')
            ->assertSet('section', 'inventario')
            ->assertSet('equipoId', null)
            ->assertSet('marca', '')
            ->assertSet('foto', null)
            ->assertSet('fotoActual', null)
            ->assertHasNoErrors();

        $this->assertSame('CAVI', $equipo->fresh()->marca);
        $this->assertSame(1, EquipoElectronico::query()->count());
        Storage::disk('public')->assertExists($photoPath);

        $component->call('openSection', 'nuevo-equipo')
            ->assertSet('section', 'nuevo-equipo')
            ->assertSet('equipoId', null)
            ->assertSet('marca', '')
            ->assertSet('foto', null)
            ->assertSet('fotoActual', null)
            ->assertDontSee('wire:model="robo_ext"', false)
            ->assertDontSee('Fotografía actual')
            ->assertDontSee(asset('storage/' . $photoPath), false);
    }

    public function test_inventory_and_details_show_a_placeholder_when_the_photo_is_missing(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $equipo = EquipoElectronico::query()->create(
            $this->equipmentData(Obra::query()->create(['nombre' => 'Obra Centro']))
        );
        $equipoSinArchivo = EquipoElectronico::query()->create(
            array_merge(
                $this->equipmentData(
                    $equipo->obra,
                    'equipos/fotos/fotografia-eliminada.jpg'
                ),
                ['no_serie' => 'SERIE-SIN-ARCHIVO']
            )
        );

        Storage::disk('public')->assertMissing('equipos/fotos/fotografia-eliminada.jpg');

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->assertSee('Sin fotografía')
            ->call('viewEquipoDetails', $equipo->id)
            ->assertSee('Sin fotografía')
            ->assertSee('Obra Centro')
            ->assertSee('Sin asignar');

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->call('viewEquipoDetails', $equipoSinArchivo->id)
            ->assertSee('Sin fotografía');
    }

    public function test_edit_keeps_the_same_equipment_and_preserves_or_replaces_its_photo(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $oldPhotoPath = 'equipos/fotos/old.jpg';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $equipo = EquipoElectronico::query()->create(
            $this->equipmentData(
                Obra::query()->create(['nombre' => 'Obra Sur']),
                $oldPhotoPath
            )
        );
        DB::table('equipos_electronicos')
            ->where('id', $equipo->id)
            ->update(['robo_ext' => 'ño']);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $equipo->id)
            ->assertDontSee('wire:model="funcionalidad"', false)
            ->assertDontSee('wire:model="estatus"', false)
            ->assertDontSee('Funcionalidad')
            ->assertDontSee('Estatus')
            ->assertDontSee('wire:model="robo_ext"', false)
            ->set('marca', 'Marca conservada')
            ->call('updateEquipo')
            ->assertHasNoErrors()
            ->assertSet('equipoId', null)
            ->assertSet('marca', '')
            ->assertSet('foto', null)
            ->assertSet('fotoActual', null);

        $this->assertSame(1, EquipoElectronico::query()->count());
        $this->assertSame($equipo->id, $equipo->fresh()->id);
        $this->assertSame('Marca conservada', $equipo->fresh()->marca);
        $this->assertSame($oldPhotoPath, $equipo->fresh()->foto);
        $this->assertSame('ño', $equipo->fresh()->robo_ext);
        Storage::disk('public')->assertExists($oldPhotoPath);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->assertSee('Registro legado por revisar');

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $equipo->id)
            ->set('foto', $this->pngUpload('new-photo.png'))
            ->call('updateEquipo')
            ->assertHasNoErrors();

        $newPhotoPath = $equipo->fresh()->foto;
        $this->assertSame(1, EquipoElectronico::query()->count());
        $this->assertNotSame($oldPhotoPath, $newPhotoPath);
        $this->assertStringStartsWith('equipos/fotos/', $newPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $equipo->id)
            ->assertSee('Fotografía actual')
            ->assertSee('Reemplazar fotografía')
            ->assertSee(asset('storage/' . $newPhotoPath), false);
    }

    public function test_failed_photo_replacement_keeps_the_old_photo_and_removes_only_the_new_upload(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $oldPhotoPath = 'equipos/fotos/old.jpg';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $equipo = EquipoElectronico::query()->create(
            $this->equipmentData(
                Obra::query()->create(['nombre' => 'Obra Este']),
                $oldPhotoPath
            )
        );

        DB::statement(
            "CREATE TRIGGER fail_equipment_update BEFORE UPDATE ON equipos_electronicos BEGIN SELECT RAISE(FAIL, 'equipment update failed'); END"
        );

        try {
            Livewire::actingAs($admin)->test(Inicio::class)
                ->call('editEquipo', $equipo->id)
                ->set('foto', $this->pngUpload('failed-replacement.png'))
                ->call('updateEquipo');
            $this->fail('The database update should fail.');
        } catch (QueryException) {
            $this->assertSame($oldPhotoPath, $equipo->fresh()->foto);
            Storage::disk('public')->assertExists($oldPhotoPath);
            $this->assertSame(
                [$oldPhotoPath],
                Storage::disk('public')->allFiles('equipos/fotos')
            );
        }
    }

    public function test_systems_consultation_cannot_open_mutation_flows_or_edit_equipment(): void
    {
        $this->seed();
        Storage::fake('public');

        $consulta = $this->systemsUser(User::TIPO_CONSULTA);
        $equipo = EquipoElectronico::query()->create(
            $this->equipmentData(Obra::query()->create(['nombre' => 'Obra Poniente']))
        );

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('openSection', 'nuevo-equipo')
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('saveEquipo')
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('editEquipo', $equipo->id)
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('saveAsignacion')
            ->assertForbidden();

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->assertSee('Ver detalles')
            ->assertDontSee('Editar');

        $this->assertDatabaseCount('equipos_electronicos', 1);
        $this->assertDatabaseCount('equipos_asignados', 0);
    }

    public function test_status_select_only_accepts_active_or_inactive_on_create_and_edit(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $obra = Obra::query()->create(['nombre' => 'Obra de estados']);
        $create = $this->equipmentForm($admin, $obra)
            ->assertSee('wire:model="act_ina"', false)
            ->assertSee('<option value="activo">Activo</option>', false)
            ->assertSee('<option value="inactivo">Inactivo</option>', false)
            ->set('act_ina', 'Sí')
            ->call('saveEquipo')
            ->assertHasErrors(['act_ina']);
        $this->assertMatchesRegularExpression(
            '/<select\\s+wire:model="act_ina"/s',
            $create->html()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<input[^>]*wire:model="act_ina"/s',
            $create->html()
        );

        $this->assertDatabaseCount('equipos_electronicos', 0);

        $create->set('act_ina', 'activo')
            ->call('saveEquipo')
            ->assertHasNoErrors();

        $activeEquipment = EquipoElectronico::query()->sole();
        $this->assertSame('activo', $activeEquipment->act_ina);

        $this->equipmentForm($admin, $obra)
            ->set('no_serie', 'SERIE-INACTIVO')
            ->set('act_ina', 'inactivo')
            ->call('saveEquipo')
            ->assertHasNoErrors();

        $this->assertSame(
            ['activo', 'inactivo'],
            EquipoElectronico::query()->orderBy('id')->pluck('act_ina')->all()
        );
        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->assertSee('Activo')
            ->assertSee('Inactivo');

        $legacyValues = $this->equipmentData($obra);
        $legacyValues['no_serie'] = 'SERIE-ACTIVO-MAYUSCULAS';
        $legacyValues['act_ina'] = 'ACTIVO';
        $legacyEquipment = EquipoElectronico::query()->create($legacyValues);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $legacyEquipment->id)
            ->assertSet('act_ina', 'activo')
            ->set('modelo', 'Modelo actualizado')
            ->call('updateEquipo')
            ->assertHasNoErrors();

        $this->assertSame('activo', $legacyEquipment->fresh()->act_ina);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $activeEquipment->id)
            ->assertSee('wire:model="act_ina"', false)
            ->set('act_ina', 'inactivo')
            ->call('updateEquipo')
            ->assertHasNoErrors();

        $this->assertSame('inactivo', $activeEquipment->fresh()->act_ina);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $activeEquipment->id)
            ->set('act_ina', 'Disponible')
            ->call('updateEquipo')
            ->assertHasErrors(['act_ina']);

        $this->assertSame('inactivo', $activeEquipment->fresh()->act_ina);
    }

    public function test_robo_extravio_event_is_recorded_without_changing_equipment_or_assignment(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        $obra = Obra::query()->create(['nombre' => 'Obra incidencia']);
        $equipo = EquipoElectronico::query()->create($this->equipmentData($obra));
        $trabajador = $this->createWorker();
        $asignacion = EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipo->id,
            'trabajador_id' => $trabajador->id,
            'fecha_alta' => '2026-11-20',
            'fecha_baja' => null,
        ]);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'nuevo-equipo')
            ->assertDontSee('wire:model="robo_ext"', false);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('editEquipo', $equipo->id)
            ->assertDontSee('wire:model="robo_ext"', false);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'robo-extravio')
            ->assertSee($equipo->tipo_dispositivo)
            ->assertSee($equipo->marca)
            ->assertSee($equipo->modelo)
            ->assertSee($equipo->no_serie)
            ->set('incidencia_equipo_electronico_id', $equipo->id)
            ->set('incidencia_tipo', 'extravío')
            ->set('incidencia_fecha', '2026-12-01')
            ->set('incidencia_observaciones', 'Reporte recibido')
            ->call('saveIncidenciaPatrimonial')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('incidencias_equipos_electronicos', [
            'equipo_electronico_id' => $equipo->id,
            'tipo' => 'extravío',
            'fecha' => '2026-12-01 00:00:00',
            'observaciones' => 'Reporte recibido',
        ]);
        $this->assertDatabaseCount('equipos_electronicos', 1);
        $this->assertDatabaseCount('equipos_asignados', 1);
        $this->assertSame('activo', $equipo->fresh()->act_ina);
        $this->assertNull($asignacion->fresh()->fecha_baja);

        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'inventario')
            ->assertSee('Incidencia patrimonial')
            ->assertSee('Extraviado')
            ->assertSee('Activo')
            ->call('viewEquipoDetails', $equipo->id)
            ->assertSee('Estado administrativo')
            ->assertSee('Incidencia patrimonial')
            ->assertSee('Extraviado');
    }

    public function test_only_authorized_users_can_register_robo_extravio_and_unknown_equipment_is_rejected(): void
    {
        $this->seed();
        Storage::fake('public');

        $consulta = $this->systemsUser(User::TIPO_CONSULTA);

        Livewire::actingAs($consulta)->test(Inicio::class)
            ->call('openSection', 'robo-extravio')
            ->assertDontSee('wire:submit="saveIncidenciaPatrimonial"', false)
            ->call('saveIncidenciaPatrimonial')
            ->assertForbidden();

        $this->assertDatabaseCount('incidencias_equipos_electronicos', 0);

        $admin = $this->systemsUser(User::TIPO_ADMINISTRADOR);
        Livewire::actingAs($admin)->test(Inicio::class)
            ->call('openSection', 'robo-extravio')
            ->set('incidencia_equipo_electronico_id', 999999)
            ->set('incidencia_tipo', 'robo')
            ->set('incidencia_fecha', '2026-12-01')
            ->call('saveIncidenciaPatrimonial')
            ->assertHasErrors(['incidencia_equipo_electronico_id']);

        $this->assertDatabaseCount('incidencias_equipos_electronicos', 0);
    }

    private function systemsUser(string $role): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipoUsuario = TipoUsuarioCh::query()->firstOrCreate(['nombre' => $role]);

        return User::factory()->create([
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $tipoUsuario->id,
        ]);
    }

    private function equipmentForm(User $user, Obra $obra)
    {
        $component = Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'nuevo-equipo');

        foreach ($this->equipmentData($obra) as $field => $value) {
            $component->set($field, $value);
        }

        return $component;
    }

    private function equipmentData(Obra $obra, ?string $photoPath = null): array
    {
        return [
            'obra_id' => $obra->id,
            'act_ina' => 'activo',
            'marca' => 'CAVI',
            'modelo' => 'Modelo 1',
            'no_serie' => 'SERIE-001',
            'procesador' => 'Procesador 1',
            'color' => 'Negro',
            'hd' => '512GB',
            'ram' => '16GB',
            'os' => 'Linux',
            'fecha_alta' => '2026-11-23',
            'foto' => $photoPath,
            'costos' => '15000',
            'tipo_dispositivo' => 'Computadora',
        ];
    }

    private function createWorker(array $overrides = []): Trabajador
    {
        $attributes = Trabajador::factory()->make()->getAttributes();
        unset($attributes['lugar_nacimiento_id']);

        return Trabajador::query()->create(array_merge([
            'lugar_nacimiento' => 'Chihuahua',
            'tipo_sangre_id' => TipoSangre::query()->firstOrFail()->id,
        ], $attributes, $overrides));
    }

    private function pngUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
        );
    }
}
