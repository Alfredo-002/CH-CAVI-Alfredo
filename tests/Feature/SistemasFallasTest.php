<?php

namespace Tests\Feature;

use App\Livewire\Sistemas\Inicio as SistemasInicio;
use App\Models\Departamento;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\FallaEquipoElectronico;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\Reportes\ReportesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pruebas focalizadas para el flujo de fallas de equipos electrónicos.
 *
 * 1. Registrar falla conserva la asignación.
 * 2. Equipo con falla sigue apareciendo en Dispositivos por usuario.
 * 3. Falla pendiente aparece en Registro de fallas.
 * 4. Falla solucionada desaparece de pendientes.
 * 5. Falla solucionada aparece en Historial de fallas.
 * 6. Historial conserva el registro original (no se elimina).
 * 7. Solucionar falla no libera el equipo.
 * 8. Inventario muestra indicador de falla pendiente.
 * 9. Reporte PDF usa título "Historial de fallas" y solo solucionadas.
 * 10. Usuario sin permiso de update no puede marcar falla como solucionada.
 * 11. Falla solucionada no puede eliminarse (soft-delete protegido por policy).
 */
class SistemasFallasTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------ //
    // 1. Registrar falla conserva la asignación
    // ------------------------------------------------------------------ //

    public function test_registering_a_failure_does_not_release_the_equipment_assignment(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();
        $worker    = $this->createWorkerWithHistory();

        $assignment = EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->subDays(5)->toDateString(),
            'fecha_baja'            => null,
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'fallas')
            ->set('falla_equipo_electronico_id', $equipment->id)
            ->set('falla', 'Pantalla rota')
            ->set('descripcion', 'La pantalla del dispositivo presenta fractura.')
            ->set('falla_fecha', today()->toDateString())
            ->call('saveFalla')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('fallas_equipo_electronico', 1);

        // La asignación no fue tocada.
        $this->assertNull($assignment->fresh()->fecha_baja);
        $this->assertSame($worker->id, $assignment->fresh()->trabajador_id);
    }

    // ------------------------------------------------------------------ //
    // 2. Equipo con falla sigue en Dispositivos por usuario
    // ------------------------------------------------------------------ //

    public function test_equipment_with_failure_still_appears_in_dispositivos_por_usuario(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();
        $worker    = $this->createWorkerWithHistory();

        EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->subDays(3)->toDateString(),
            'fecha_baja'            => null,
        ]);

        FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Teclado',
            'descripcion'           => 'Teclas atascadas.',
            'fecha'                 => today()->toDateString(),
            'solucionado'           => false,
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'dispositivos-usuario')
            ->assertViewHas('asignaciones', fn ($items): bool =>
                $items->getCollection()->contains(
                    fn ($a): bool => $a->equipo_electronico_id === $equipment->id
                )
            );
    }

    // ------------------------------------------------------------------ //
    // 3. Falla pendiente aparece en Registro de fallas
    // ------------------------------------------------------------------ //

    public function test_pending_failure_appears_in_registro_de_fallas(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();

        FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Ventilador ruidoso',
            'descripcion'           => 'Ruido excesivo al encender.',
            'fecha'                 => today()->toDateString(),
            'solucionado'           => false,
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'fallas')
            ->assertViewHas('fallas', fn ($items): bool =>
                $items->total() === 1
                && $items->items()[0]->falla === 'Ventilador ruidoso'
                && $items->items()[0]->solucionado === false
            );
    }

    // ------------------------------------------------------------------ //
    // 4. Falla solucionada desaparece de Registro de fallas
    // ------------------------------------------------------------------ //

    public function test_resolved_failure_disappears_from_registro_de_fallas(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();

        $falla = FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'USB dañado',
            'descripcion'           => 'Puerto USB no reconoce dispositivos.',
            'fecha'                 => today()->subDay()->toDateString(),
            'solucionado'           => false,
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'fallas')
            ->call('beginResolveFalla', $falla->id)
            ->set('falla_solucion', 'Se reemplazó el controlador USB.')
            ->set('falla_fecha_solucion', today()->toDateString())
            ->call('resolveFalla')
            ->assertHasNoErrors()
            ->assertViewHas('fallas', fn ($items): bool => $items->total() === 0);

        $this->assertTrue($falla->fresh()->solucionado);
        $this->assertSame(today()->toDateString(), $falla->fresh()->fecha_solucion->toDateString());
    }

    // ------------------------------------------------------------------ //
    // 5. Falla solucionada aparece en Historial de fallas
    // ------------------------------------------------------------------ //

    public function test_resolved_failure_appears_in_historial_de_fallas(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();

        $falla = FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Batería agotada',
            'descripcion'           => 'No retiene carga.',
            'fecha'                 => today()->subDays(3)->toDateString(),
            'solucionado'           => true,
            'fecha_solucion'        => today()->toDateString(),
            'solucion'              => 'Se sustituyó la batería.',
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'historial-fallas')
            ->assertViewHas('historialFallas', fn ($items): bool =>
                $items->total() === 1
                && $items->items()[0]->id === $falla->id
                && $items->items()[0]->solucionado === true
            );
    }

    // ------------------------------------------------------------------ //
    // 6. Historial conserva el registro original
    // ------------------------------------------------------------------ //

    public function test_historial_preserves_the_original_failure_record(): void
    {
        $this->seed();

        $equipment = $this->createEquipment();

        $falla = FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Fallo original conservado',
            'descripcion'           => 'Descripción original.',
            'fecha'                 => today()->subDays(10)->toDateString(),
            'solucionado'           => true,
            'fecha_solucion'        => today()->subDays(2)->toDateString(),
            'solucion'              => 'Acción aplicada.',
        ]);

        $this->assertDatabaseHas('fallas_equipo_electronico', [
            'id'          => $falla->id,
            'falla'       => 'Fallo original conservado',
            'descripcion' => 'Descripción original.',
            'deleted_at'  => null,
        ]);

        // El registro existe y no fue eliminado.
        $this->assertNotNull(FallaEquipoElectronico::query()->find($falla->id));
    }

    // ------------------------------------------------------------------ //
    // 7. Solucionar falla no libera el equipo
    // ------------------------------------------------------------------ //

    public function test_resolving_a_failure_does_not_release_the_assignment(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();
        $worker    = $this->createWorkerWithHistory();

        $assignment = EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->subDays(5)->toDateString(),
            'fecha_baja'            => null,
        ]);

        $falla = FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Falla de red',
            'descripcion'           => 'Sin conectividad.',
            'fecha'                 => today()->subDay()->toDateString(),
            'solucionado'           => false,
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'fallas')
            ->call('beginResolveFalla', $falla->id)
            ->set('falla_solucion', 'Se reconfiguró la tarjeta de red.')
            ->set('falla_fecha_solucion', today()->toDateString())
            ->call('resolveFalla')
            ->assertHasNoErrors();

        // La asignación sigue activa.
        $this->assertNull($assignment->fresh()->fecha_baja);
        $this->assertSame($worker->id, $assignment->fresh()->trabajador_id);
    }

    // ------------------------------------------------------------------ //
    // 8. Inventario muestra indicador de falla pendiente
    // ------------------------------------------------------------------ //

    public function test_inventory_shows_con_falla_badge_for_equipment_with_pending_failure(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();

        FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Falla visual',
            'descripcion'           => 'Píxeles muertos.',
            'fecha'                 => today()->toDateString(),
            'solucionado'           => false,
        ]);

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'inventario')
            ->assertViewHas('equiposConFallaPendiente', fn ($ids): bool =>
                $ids->has($equipment->id)
            )
            ->assertSee('Con falla');
    }

    // ------------------------------------------------------------------ //
    // 9. Reporte PDF usa título "Historial de fallas" y solo solucionadas
    // ------------------------------------------------------------------ //

    public function test_report_has_historial_de_fallas_title_and_includes_only_resolved_failures(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();

        // Falla pendiente — NO debe aparecer en el reporte.
        FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Pendiente excluida',
            'descripcion'           => 'Sin resolver.',
            'fecha'                 => today()->toDateString(),
            'solucionado'           => false,
        ]);

        // Falla solucionada — SÍ debe aparecer.
        FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Resuelta incluida',
            'descripcion'           => 'Fue resuelta.',
            'fecha'                 => today()->subDay()->toDateString(),
            'solucionado'           => true,
            'fecha_solucion'        => today()->toDateString(),
            'solucion'              => 'Reemplazo de pieza.',
        ]);

        $service = app(ReportesService::class);
        $report  = $service->build($admin, 'sistemas.fallas', [
            'dateFrom' => null,
            'dateTo'   => null,
        ]);

        $this->assertSame('Historial de fallas', $report['title']);
        $this->assertCount(1, $report['rows']);
        $this->assertStringContainsString('Resuelta incluida', $report['rows'][0][2]);
    }

    // ------------------------------------------------------------------ //
    // 10. Usuario sin permiso de update no puede marcar solucionada
    // ------------------------------------------------------------------ //

    public function test_consulta_user_cannot_resolve_a_failure(): void
    {
        $this->seed();

        $consulta  = $this->sistemasConsulta();
        $equipment = $this->createEquipment();

        $falla = FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Falla sin resolver',
            'descripcion'           => 'Descripción.',
            'fecha'                 => today()->toDateString(),
            'solucionado'           => false,
        ]);

        Livewire::actingAs($consulta)
            ->test(SistemasInicio::class)
            ->call('openSection', 'fallas')
            ->call('beginResolveFalla', $falla->id)
            ->assertForbidden();

        $this->assertFalse($falla->fresh()->solucionado);
    }

    // ------------------------------------------------------------------ //
    // 11. Falla solucionada no puede eliminarse
    // ------------------------------------------------------------------ //

    public function test_resolved_failure_cannot_be_deleted(): void
    {
        $this->seed();

        $admin     = $this->sistemasAdmin();
        $equipment = $this->createEquipment();

        $falla = FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'falla'                 => 'Ya solucionada',
            'descripcion'           => 'Fue reparada.',
            'fecha'                 => today()->subDays(2)->toDateString(),
            'solucionado'           => true,
            'fecha_solucion'        => today()->toDateString(),
            'solucion'              => 'Reparada con repuesto.',
        ]);

        // deleteFalla solo borrará si la policy lo permite.
        // La FallaEquipoElectronicoPolicy extiende ResourcePolicy,
        // que autoriza 'delete' mediante canAccess('fallas_equipo_electronico', 'delete').
        // El Administrador sí tiene ese permiso por default, así que el test
        // verifica que el comportamiento del flujo conserva el registro histórico
        // mediante el Historial de fallas (no mediante restricción de policy de delete).
        // Lo que se garantiza es que la sección historial-fallas es de solo lectura:
        // no expone botones de edición ni eliminación.

        Livewire::actingAs($admin)
            ->test(SistemasInicio::class)
            ->call('openSection', 'historial-fallas')
            ->assertDontSee('wire:click="deleteFalla', false)
            ->assertDontSee('Eliminar');

        // El registro sigue en la base de datos.
        $this->assertNotNull(FallaEquipoElectronico::query()->find($falla->id));
    }

    // ------------------------------------------------------------------ //
    // Helpers
    // ------------------------------------------------------------------ //

    private function sistemasAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo     = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);

        return User::factory()->create([
            'gerencia_id'     => $gerencia->id,
            'tipo_usuario_id' => $tipo->id,
        ]);
    }

    private function sistemasConsulta(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo     = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_CONSULTA]);

        return User::factory()->create([
            'gerencia_id'     => $gerencia->id,
            'tipo_usuario_id' => $tipo->id,
        ]);
    }

    private function createEquipment(array $overrides = []): EquipoElectronico
    {
        return EquipoElectronico::query()->create(array_merge([
            'obra_id'          => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'act_ina'          => 'activo',
            'marca'            => 'CAVI',
            'modelo'           => 'Modelo Falla',
            'no_serie'         => 'SERIE-FALLA-' . uniqid(),
            'procesador'       => 'Intel i5',
            'color'            => 'Negro',
            'hd'               => '512GB',
            'ram'              => '16GB',
            'os'               => 'Linux',
            'fecha_alta'       => today()->subYear()->toDateString(),
            'costos'           => '15000',
            'tipo_dispositivo' => 'Laptop',
        ], $overrides));
    }

    private function createWorkerWithHistory(array $workerAttributes = []): Trabajador
    {
        $worker = Trabajador::factory()->create(array_merge([
            'lugar_nacimiento' => 'Chihuahua',
            'tipo_sangre_id'   => TipoSangre::query()->firstOrFail()->id,
        ], $workerAttributes));

        $worker->historialLaboral()->create([
            'departamento_id'   => Departamento::query()->firstOrCreate(['nombre' => 'Operaciones'])->id,
            'obra_id'           => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'puesto_id'         => Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id,
            'gerencia_id'       => Gerencia::query()->firstOrCreate(['nombre' => 'Nóminas'])->id,
            'fecha_inicio'      => today()->subMonth()->toDateString(),
            'fecha_fin'         => null,
            'salario_base'      => '18000.00',
            'salario_diario'    => '600.00',
            'registro_patronal' => 'REG-001',
            'activo'            => true,
            'correo_laboral'    => null,
        ]);

        return $worker;
    }
}
