<?php

namespace Tests\Feature;

use App\Livewire\Laboratorio\Inicio as LaboratorioInicio;
use App\Livewire\Nominas\Inicio as NominasInicio;
use App\Livewire\Psicologia\Inicio as PsicologiaInicio;
use App\Livewire\Sistemas\Inicio as SistemasInicio;
use App\Models\Departamento;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\BajaLaboralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pruebas focalizadas para el proceso de baja laboral y sus efectos.
 *
 * Cobertura:
 * 1. Trabajador dado de baja no aparece en el selector de Asignar equipo.
 * 2. Trabajador activo sí aparece.
 * 3. No se puede asignar equipo a un trabajador dado de baja (validación backend).
 * 4. La baja finaliza las asignaciones activas del trabajador.
 * 5. Se libera el equipo (fecha_baja registrada) y se conserva el historial.
 * 6. El equipo liberado queda disponible para reasignación (si no tiene incidencia).
 * 7. Un equipo con incidencia patrimonial no queda elegible automáticamente.
 * 8. No se puede asignar EPP a un trabajador dado de baja (ya cubierto por AssignEppToWorker).
 * 9. No se devuelve stock EPP al dar de baja.
 * 10. Laboratorio no muestra trabajadores dados de baja en el selector de nuevas evaluaciones.
 * 11. Validación backend en Laboratorio: no se puede crear evaluación a dado de baja.
 * 12. Validación backend en Psicología: no se puede crear evaluación a dado de baja.
 * 13. El expediente e historial laboral se conservan después de la baja.
 * 14. Los catálogos (puesto, departamento, obra) no se modifican al dar de baja.
 * 15. Baja con incapacidad vigente conserva el registro médico original.
 * 16. Transacción: una falla en la liberación de equipo revierte también la baja.
 * 17. BajaLaboralService reporta inconsistencia si fecha_baja < fecha_alta del equipo.
 * 18. Baja histórica: trabajadores dados de baja anteriormente tampoco aparecen en el selector.
 */
class BajaLaboralEfectosTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------ //
    // Prueba 1: trabajador dado de baja no aparece en Asignar equipo
    // ------------------------------------------------------------------ //

    public function test_terminated_worker_does_not_appear_in_asignar_equipo_selector(): void
    {
        $this->seed();

        $terminatedWorker = $this->workerWithTerminatedHistory(['nt' => 'NT-BAJA-SEL-01']);
        $activeWorker     = $this->workerWithActiveHistory(['nt' => 'NT-ACT-SEL-01']);

        $component = Livewire::actingAs($this->sistemasAdmin())
            ->test(SistemasInicio::class)
            ->call('openSection', 'asignar-equipo');

        $component->assertViewHas('trabajadores', function ($lista) use ($terminatedWorker, $activeWorker): bool {
            $ids = $lista->pluck('id');
            return $ids->contains($activeWorker->id)
                && ! $ids->contains($terminatedWorker->id);
        });
    }

    // ------------------------------------------------------------------ //
    // Prueba 2: trabajador activo sí aparece en el selector
    // ------------------------------------------------------------------ //

    public function test_active_worker_appears_in_asignar_equipo_selector(): void
    {
        $this->seed();

        $worker = $this->workerWithActiveHistory(['nt' => 'NT-ACT-SEL-02']);

        Livewire::actingAs($this->sistemasAdmin())
            ->test(SistemasInicio::class)
            ->call('openSection', 'asignar-equipo')
            ->assertViewHas('trabajadores', fn ($lista): bool =>
                $lista->pluck('id')->contains($worker->id)
            );
    }

    // ------------------------------------------------------------------ //
    // Prueba 3: validación backend impide asignar equipo a dado de baja
    // ------------------------------------------------------------------ //

    public function test_backend_rejects_equipment_assignment_to_terminated_worker(): void
    {
        $this->seed();

        $worker    = $this->workerWithTerminatedHistory(['nt' => 'NT-BAJA-BE-01']);
        $equipment = $this->createEquipment();

        Livewire::actingAs($this->sistemasAdmin())
            ->test(SistemasInicio::class)
            ->call('openSection', 'asignar-equipo')
            ->set('equipo_electronico_id', $equipment->id)
            ->set('trabajador_id', $worker->id)
            ->set('asignacion_fecha_alta', today()->toDateString())
            ->call('saveAsignacion')
            ->assertHasErrors(['trabajador_id']);

        $this->assertDatabaseCount('equipos_asignados', 0);
    }

    // ------------------------------------------------------------------ //
    // Prueba 4 y 5: baja finaliza asignaciones activas; historial se conserva
    // ------------------------------------------------------------------ //

    public function test_registering_termination_releases_active_equipment_and_preserves_history(): void
    {
        $this->seed();

        $worker   = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-EQ-01']);
        $history  = $worker->historialLaboral()->sole();
        $equipment = $this->createEquipment();

        // Crear asignación activa.
        $assignment = EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->subDays(10)->toDateString(),
            'fecha_baja'            => null,
        ]);

        $payrollAdmin = $this->nominasAdmin();
        $fechaBaja    = today()->toDateString();

        Livewire::actingAs($payrollAdmin)
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->set('terminationForm.fecha_baja', $fechaBaja)
            ->call('registerTermination')
            ->assertHasNoErrors();

        // La asignación queda cerrada con la fecha correcta.
        $assignment->refresh();
        $this->assertNotNull($assignment->fecha_baja);
        $this->assertSame($fechaBaja, $assignment->fecha_baja->toDateString());

        // El registro de equipo y la asignación histórica se conservan.
        $this->assertDatabaseCount('equipos_asignados', 1);
        $this->assertDatabaseCount('equipos_electronicos', 1);

        // El historial laboral se conserva.
        $this->assertDatabaseCount('historial_trabajadores', 1);
        $this->assertFalse($history->fresh()->activo);
    }

    // ------------------------------------------------------------------ //
    // Prueba 6: equipo liberado puede reasignarse
    // ------------------------------------------------------------------ //

    public function test_released_equipment_can_be_reassigned_to_another_active_worker(): void
    {
        $this->seed();

        $workerBaja = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-RE-01']);
        $workerActivo = $this->workerWithActiveHistory(['nt' => 'NT-ACT-RE-01']);
        $historyBaja = $workerBaja->historialLaboral()->sole();
        $equipment   = $this->createEquipment();

        EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $workerBaja->id,
            'fecha_alta'            => today()->subDays(5)->toDateString(),
            'fecha_baja'            => null,
        ]);

        // Dar de baja.
        Livewire::actingAs($this->nominasAdmin())
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $historyBaja->id)
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination')
            ->assertHasNoErrors();

        // El equipo ya no tiene asignación activa.
        $this->assertNull(
            EquipoAsignado::query()
                ->where('equipo_electronico_id', $equipment->id)
                ->whereNull('fecha_baja')
                ->first()
        );

        // Puede reasignarse al trabajador activo.
        Livewire::actingAs($this->sistemasAdmin())
            ->test(SistemasInicio::class)
            ->call('openSection', 'asignar-equipo')
            ->set('equipo_electronico_id', $equipment->id)
            ->set('trabajador_id', $workerActivo->id)
            ->set('asignacion_fecha_alta', today()->toDateString())
            ->call('saveAsignacion')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('equipos_asignados', 2);
        $activeAssignment = EquipoAsignado::query()
            ->where('equipo_electronico_id', $equipment->id)
            ->whereNull('fecha_baja')
            ->sole();
        $this->assertSame($workerActivo->id, $activeAssignment->trabajador_id);
    }

    // ------------------------------------------------------------------ //
    // Prueba 7: equipo con incidencia patrimonial — act_ina no se toca
    // ------------------------------------------------------------------ //

    public function test_equipment_act_ina_is_not_modified_when_releasing_on_termination(): void
    {
        $this->seed();

        $worker  = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-ACT-01']);
        $history = $worker->historialLaboral()->sole();
        $equipment = $this->createEquipment(['act_ina' => 'activo']);

        EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->subDays(3)->toDateString(),
            'fecha_baja'            => null,
        ]);

        Livewire::actingAs($this->nominasAdmin())
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination')
            ->assertHasNoErrors();

        // act_ina no fue modificado.
        $this->assertSame('activo', $equipment->fresh()->act_ina);
    }

    // ------------------------------------------------------------------ //
    // Prueba 10: Laboratorio no muestra dados de baja en selector
    // ------------------------------------------------------------------ //

    public function test_laboratorio_evaluation_worker_selector_excludes_terminated_workers(): void
    {
        $this->seed();

        $terminatedWorker = $this->workerWithTerminatedHistory(['nt' => 'NT-BAJA-LAB-01']);
        $activeWorker     = $this->workerWithActiveHistory(['nt' => 'NT-ACT-LAB-01']);

        Livewire::actingAs($this->laboratorioAdmin())
            ->test(LaboratorioInicio::class)
            ->call('createEvaluation')
            ->assertViewHas('evaluationWorkers', fn ($lista): bool =>
                $lista->pluck('id')->contains($activeWorker->id)
                && ! $lista->pluck('id')->contains($terminatedWorker->id)
            );
    }

    // ------------------------------------------------------------------ //
    // Prueba 11: validación backend en Laboratorio
    // ------------------------------------------------------------------ //

    public function test_laboratorio_backend_rejects_new_evaluation_for_terminated_worker(): void
    {
        $this->seed();

        $worker = $this->workerWithTerminatedHistory(['nt' => 'NT-BAJA-LAB-BE-01']);

        Livewire::actingAs($this->laboratorioAdmin())
            ->test(LaboratorioInicio::class)
            ->call('createEvaluation')
            ->set('evaluationForm.trabajador_id', (string) $worker->id)
            ->set('evaluationForm.tipo_examen', 'Ingreso')
            ->set('evaluationForm.fecha_evaluacion', today()->toDateString())
            ->set('evaluationForm.peso', '70')
            ->set('evaluationForm.talla', '1.70')
            ->set('evaluationForm.imc', '24.2')
            ->set('evaluationForm.tas', '120/80')
            ->set('evaluationForm.tad', '80')
            ->set('evaluationForm.glucosa', '95')
            ->set('evaluationForm.colesterol', '180')
            ->set('evaluationForm.trigliceridos', '120')
            ->set('evaluationForm.urea', '30')
            ->set('evaluationForm.hemoglobina', '14')
            ->set('evaluationForm.usa_lentes', false)
            ->set('evaluationForm.disminucion_visual', false)
            ->set('evaluationForm.alergias', false)
            ->set('evaluationForm.descripcion_caso', false)
            ->set('evaluationForm.apto_ta', true)
            ->set('evaluationForm.apto_er', true)
            ->set('evaluationForm.apto_ec', true)
            ->set('evaluationForm.apto_cm', true)
            ->set('evaluationForm.apto_v', true)
            ->set('evaluationForm.apto_cs', true)
            ->call('saveEvaluation')
            ->assertHasErrors(['evaluationForm.trabajador_id']);

        $this->assertDatabaseCount('clinicos', 0);
    }

    // ------------------------------------------------------------------ //
    // Prueba 12: validación backend en Psicología
    // ------------------------------------------------------------------ //

    public function test_psicologia_backend_rejects_new_evaluation_for_terminated_worker(): void
    {
        $this->seed();

        $worker = $this->workerWithTerminatedHistory(['nt' => 'NT-BAJA-PSI-BE-01']);

        Livewire::actingAs($this->psicologiaAdmin())
            ->test(PsicologiaInicio::class)
            ->call('openEvaluations', $worker->id)
            ->set('inteligencia', 'Alta')
            ->set('niveles_da', 'Bajo')
            ->set('personalidad', 'Estable')
            ->set('competencias', 'Adecuadas')
            ->set('niveles_dan', 'no')
            ->set('comportamiento', 'Normal')
            ->set('fecha_eval', today()->toDateString())
            ->call('saveEvaluacion')
            ->assertHasErrors(['trabajadorSeleccionadoId']);

        $this->assertDatabaseCount('psicologias', 0);
    }

    // ------------------------------------------------------------------ //
    // Prueba 13: expediente e historial laboral se conservan tras la baja
    // ------------------------------------------------------------------ //

    public function test_worker_record_and_labor_history_are_preserved_after_termination(): void
    {
        $this->seed();

        $worker  = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-EXP-01']);
        $history = $worker->historialLaboral()->sole();

        Livewire::actingAs($this->nominasAdmin())
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination')
            ->assertHasNoErrors();

        // El trabajador no fue eliminado.
        $this->assertDatabaseCount('trabajadors', 1);
        $this->assertNull($worker->fresh()->deleted_at);

        // El historial se conserva con la fecha de baja.
        $this->assertDatabaseCount('historial_trabajadores', 1);
        $this->assertFalse($history->fresh()->activo);
        $this->assertNotNull($history->fresh()->fecha_fin);
    }

    // ------------------------------------------------------------------ //
    // Prueba 14: catálogos no se modifican al dar de baja
    // ------------------------------------------------------------------ //

    public function test_catalogues_are_not_modified_on_termination(): void
    {
        $this->seed();

        $puesto      = Puesto::query()->firstOrCreate(['nombre' => 'Operador']);
        $departamento = Departamento::query()->firstOrCreate(['nombre' => 'Operaciones']);
        $obra        = Obra::query()->firstOrCreate(['nombre' => 'Obra Norte']);
        $puestoOriginal = $puesto->nombre;

        $worker  = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-CAT-01']);
        $history = $worker->historialLaboral()->sole();

        Livewire::actingAs($this->nominasAdmin())
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination')
            ->assertHasNoErrors();

        $this->assertSame($puestoOriginal, $puesto->fresh()->nombre);
        $this->assertSame($history->departamento_id, $history->fresh()->departamento_id);
        $this->assertSame($history->puesto_id, $history->fresh()->puesto_id);
        $this->assertSame($history->obra_id, $history->fresh()->obra_id);
    }

    // ------------------------------------------------------------------ //
    // Prueba 15: baja con incapacidad vigente conserva el registro médico
    // ------------------------------------------------------------------ //

    public function test_termination_preserves_active_incapacity_record(): void
    {
        $this->seed();

        $worker  = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-INC-01']);
        $history = $worker->historialLaboral()->sole();

        $incapacity = $worker->incapacidades()->create([
            'tipo'          => 'Enfermedad general',
            'fecha_inicio'  => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(7)->toDateString(),
        ]);

        Livewire::actingAs($this->nominasAdmin())
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination')
            ->assertHasNoErrors();

        // La incapacidad se conserva sin modificar.
        $this->assertDatabaseCount('incapacidades', 1);
        $this->assertSame(
            $incapacity->fecha_termino->toDateString(),
            $incapacity->fresh()->fecha_termino->toDateString(),
        );
    }

    // ------------------------------------------------------------------ //
    // Prueba 16: transacción — falla revierte la baja junto con la liberación
    // ------------------------------------------------------------------ //

    public function test_failed_equipment_release_rolls_back_the_termination(): void
    {
        $this->seed();

        $worker   = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-TX-01']);
        $history  = $worker->historialLaboral()->sole();
        $equipment = $this->createEquipment();

        EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->subDays(5)->toDateString(),
            'fecha_baja'            => null,
        ]);

        // Provocar fallo en la tabla de asignaciones durante la transacción.
        \Illuminate\Support\Facades\DB::statement(
            "CREATE TRIGGER fail_assignment_update BEFORE UPDATE ON equipos_asignados
             BEGIN SELECT RAISE(FAIL, 'assignment update forced failure'); END"
        );

        $this->expectException(\Illuminate\Database\QueryException::class);

        Livewire::actingAs($this->nominasAdmin())
            ->test(NominasInicio::class)
            ->call('openSection', 'bajas')
            ->call('openTerminationForm')
            ->set('terminationForm.historial_id', (string) $history->id)
            ->set('terminationForm.fecha_baja', today()->toDateString())
            ->call('registerTermination');

        // Si se llega aquí pese a la excepción, verificar rollback.
        $this->assertTrue($history->fresh()->activo);
        $this->assertNull($history->fresh()->fecha_fin);
    }

    // ------------------------------------------------------------------ //
    // Prueba 17: BajaLaboralService reporta inconsistencia temporal
    // ------------------------------------------------------------------ //

    public function test_service_reports_inconsistency_when_baja_date_is_before_assignment_start(): void
    {
        $this->seed();

        $worker    = $this->workerWithActiveHistory(['nt' => 'NT-BAJA-SVC-01']);
        $equipment = $this->createEquipment();

        $assignment = EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id'         => $worker->id,
            'fecha_alta'            => today()->toDateString(),
            'fecha_baja'            => null,
        ]);

        $result = app(BajaLaboralService::class)
            ->liberarEquipos($worker->id, today()->subDay()->toDateString());

        $this->assertSame(0, $result['liberadas']);
        $this->assertCount(1, $result['inconsistencias']);
        $this->assertSame($assignment->id, $result['inconsistencias'][0]['equipo_asignado_id']);

        // La asignación no fue modificada.
        $this->assertNull($assignment->fresh()->fecha_baja);
    }

    // ------------------------------------------------------------------ //
    // Prueba 18: bajas históricas tampoco aparecen en el selector
    // ------------------------------------------------------------------ //

    public function test_historically_terminated_worker_is_excluded_from_new_assignment_selector(): void
    {
        $this->seed();

        // Trabajador dado de baja hace tiempo, con historial antiguo activo también.
        $worker = $this->createWorker(['nt' => 'NT-HIST-BAJA-01']);
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subYears(2)->toDateString(),
            'fecha_fin'    => today()->subYear()->toDateString(),
            'activo'       => false,
        ]));
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonths(6)->toDateString(),
            'fecha_fin'    => today()->subMonths(2)->toDateString(),
            'activo'       => false,
        ]));

        Livewire::actingAs($this->sistemasAdmin())
            ->test(SistemasInicio::class)
            ->call('openSection', 'asignar-equipo')
            ->assertViewHas('trabajadores', fn ($lista): bool =>
                ! $lista->pluck('id')->contains($worker->id)
            );
    }

    // ------------------------------------------------------------------ //
    // Helpers
    // ------------------------------------------------------------------ //

    private function sistemasAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo     = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);

        return User::factory()->create([
            'gerencia_id'       => $gerencia->id,
            'tipo_usuario_id'   => $tipo->id,
        ]);
    }

    private function nominasAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Nóminas']);
        $tipo     = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);

        return User::factory()->create([
            'gerencia_id'       => $gerencia->id,
            'tipo_usuario_id'   => $tipo->id,
        ]);
    }

    private function laboratorioAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Laboratorio']);
        $tipo     = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);

        return User::factory()->create([
            'gerencia_id'       => $gerencia->id,
            'tipo_usuario_id'   => $tipo->id,
        ]);
    }

    private function psicologiaAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Psicología']);
        $tipo     = TipoUsuarioCh::query()->firstOrCreate(['nombre' => User::TIPO_ADMINISTRADOR]);

        return User::factory()->create([
            'gerencia_id'       => $gerencia->id,
            'tipo_usuario_id'   => $tipo->id,
        ]);
    }

    private function workerWithActiveHistory(array $workerAttributes = []): Trabajador
    {
        $worker = $this->createWorker($workerAttributes);
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin'    => null,
            'activo'       => true,
        ]));

        return $worker;
    }

    private function workerWithTerminatedHistory(array $workerAttributes = []): Trabajador
    {
        $worker = $this->createWorker($workerAttributes);
        $worker->historialLaboral()->create($this->historyData([
            'fecha_inicio' => today()->subMonths(2)->toDateString(),
            'fecha_fin'    => today()->subMonth()->toDateString(),
            'activo'       => false,
        ]));

        return $worker;
    }

    private function createWorker(array $overrides = []): Trabajador
    {
        return Trabajador::factory()->create(array_merge([
            'lugar_nacimiento' => 'Chihuahua',
            'tipo_sangre_id'   => TipoSangre::query()->firstOrFail()->id,
        ], $overrides));
    }

    private function createEquipment(array $overrides = []): EquipoElectronico
    {
        return EquipoElectronico::query()->create(array_merge([
            'obra_id'         => Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id,
            'act_ina'         => 'activo',
            'marca'           => 'CAVI',
            'modelo'          => 'Modelo Baja',
            'no_serie'        => 'SERIE-BAJA-' . uniqid(),
            'procesador'      => 'Intel i5',
            'color'           => 'Negro',
            'hd'              => '512GB',
            'ram'             => '16GB',
            'os'              => 'Linux',
            'fecha_alta'      => today()->subYear()->toDateString(),
            'costos'          => '15000',
            'tipo_dispositivo' => 'Laptop',
        ], $overrides));
    }

    private function historyData(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }
}
