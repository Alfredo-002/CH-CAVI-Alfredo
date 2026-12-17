<?php

namespace Tests\Feature;

use App\Livewire\ConsultaGlobal\Inicio;
use App\Livewire\ConsultaGlobal\Expediente as ConsultaGlobalExpediente;
use App\Livewire\Trabajadores\Expediente;
use App\Models\Clinico;
use App\Models\EquipoElectronico;
use App\Models\EquipoSeguridad;
use App\Models\Departamento;
use App\Models\Empresa;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Psicologia;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\UserPermission;
use App\Support\Reportes\ReportesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ConsultaGlobalTest extends TestCase
{
    use RefreshDatabase;

    public function test_consulta_global_redirects_to_read_only_panel_and_other_management_stays_restricted(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();

        $this->actingAs($user)->get('/inicio')
            ->assertRedirect(route('consulta-global.inicio'));
        $this->actingAs($user)->get('/consulta-global')->assertOk()
            ->assertSee('Consulta Global')
            ->assertSee('Trabajadores')
            ->assertSee('Equipos electrónicos')
            ->assertSee('Seguridad y EPP')
            ->assertSee('Reportes')
            ->assertDontSee('Psicología')
            ->assertDontSee('Laboratorio')
            ->assertDontSee('Nóminas')
            ->assertDontSee('Vacaciones');

        $systems = $this->userInGerencia('Sistemas');
        $this->assertTrue($systems->canAccess('equipos_electronicos', 'view'));
        $this->actingAs($systems)->get('/consulta-global')->assertForbidden();
    }

    public function test_worker_directory_uses_existing_read_only_global_expediente(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();
        $empresa = Empresa::query()->create([
            'razon_social' => 'Empresa global de prueba',
            'rfc' => 'EGP010101ABC',
            'dom_fiscal' => 'Domicilio fiscal de prueba',
        ]);
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-GLOBAL-01',
            'nombre' => 'Consulta',
            'apellido_paterno' => 'Global',
            'empresa_id' => $empresa->id,
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'trabajadores')
            ->call('setWorkerStatusTab', 'inactivos')
            ->assertSee('NT-GLOBAL-01')
            ->assertSee('Empresa global de prueba')
            ->assertSee('Ver expediente')
            ->assertSee('Activos')
            ->assertSee('Inactivos / Bajas');

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', ['trabajador' => $worker, 'origen' => 'consulta-global']))
            ->assertOk()
            ->assertSee('Regresar a Consulta Global')
            ->assertDontSee('Editar información')
            ->assertDontSee('Agregar registro')
            ->assertDontSee('Guardar cambios')
            ->assertSee($worker->curp)
            ->assertSee('Empresa global de prueba')
            ->assertSee('EGP010101ABC')
            ->assertSee('Domicilio fiscal de prueba');
        $this->actingAs($user)
            ->get(route('consulta-global.trabajadores.expediente', $worker))
            ->assertOk()
            ->assertSee('Empresa global de prueba')
            ->assertSee('EGP010101ABC')
            ->assertSee('Domicilio fiscal de prueba');
        $this->actingAs($user)->getJson('/api/trabajadores')
            ->assertOk()
            ->assertJsonPath('data.0.nt', 'NT-GLOBAL-01')
            ->assertJsonPath('data.0.curp', $worker->curp);
        $this->actingAs($user)->getJson("/api/trabajadores/{$worker->id}")
            ->assertOk()
            ->assertJsonPath('curp', $worker->curp);

        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'datos_personales',
            'action' => 'view',
            'allowed' => true,
        ]);
        $this->actingAs($user)->getJson("/api/trabajadores/{$worker->id}")
            ->assertOk()
            ->assertJsonPath('curp', $worker->curp);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('editInformation')
            ->assertForbidden();

        $this->actingAs($user)->postJson('/api/trabajadores', [
            'nt' => 'NT-BLOCKED-1',
            'nombre' => 'No',
            'apellido_paterno' => 'Permitido',
            'sexo' => 'hombre',
            'curp' => 'AAAAAAAAAAAAAAAAAA',
            'fecha_nacimiento' => '1990-01-01',
            'lugar_nacimiento' => 'Zacatecas',
            'tipo_sangre_id' => \App\Models\TipoSangre::query()->value('id'),
            'empresa_id' => $empresa->id,
        ])->assertForbidden();
        $this->actingAs($user)->patchJson("/api/trabajadores/{$worker->id}", [
            'nombre' => 'Cambio no autorizado',
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/trabajadores/{$worker->id}")->assertForbidden();
        $this->assertSame('Consulta', $worker->fresh()->nombre);
    }

    public function test_dashboard_counts_real_active_and_terminated_employment_history(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();
        $organization = GerenciaTrabajador::query()->create(['nombre' => 'Capital Humano']);
        $department = Departamento::query()->create(['nombre' => 'Operación']);
        $position = Puesto::query()->create(['nombre' => 'Operador']);
        $obra = Obra::query()->create(['nombre' => 'Obra Dashboard']);
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);

        $histories = [];
        foreach ([
            ['NT-ACTIVO-CG', today()->subDays(30)->toDateString(), null, true],
            ['NT-BAJA-CG', today()->subDays(90)->toDateString(), today()->subDay()->toDateString(), true],
        ] as [$nt, $startDate, $endDate, $active]) {
            $worker = Trabajador::factory()->create(['nt' => $nt]);
            HistorialTrabajador::query()->create([
                'trabajador_id' => $worker->id,
                'gerencia_id' => $gerencia->id,
                'gerencia_trabajador_id' => $organization->id,
                'departamento_id' => $department->id,
                'puesto_id' => $position->id,
                'obra_id' => $obra->id,
                'fecha_inicio' => $startDate,
                'fecha_fin' => $endDate,
                'salario_base' => 1000,
                'salario_diario' => 100,
                'registro_patronal' => 'RP-1',
                'activo' => $active,
            ]);
            $histories[$nt] = $worker;
        }

        HistorialTrabajador::query()->create([
            'trabajador_id' => $histories['NT-ACTIVO-CG']->id,
            'gerencia_id' => $gerencia->id,
            'gerencia_trabajador_id' => $organization->id,
            'departamento_id' => $department->id,
            'puesto_id' => $position->id,
            'obra_id' => $obra->id,
            'fecha_inicio' => today()->subDays(60)->toDateString(),
            'fecha_fin' => today()->subDays(31)->toDateString(),
            'salario_base' => 555,
            'salario_diario' => 55,
            'registro_patronal' => 'RP-OLD',
            'activo' => true,
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->assertViewHas('dashboard', fn (array $metrics): bool => $metrics['Trabajadores registrados'] === 2
                && $metrics['Trabajadores activos'] === 1
                && $metrics['Trabajadores dados de baja'] === 1);

        Livewire::actingAs($user)->test(ConsultaGlobalExpediente::class, ['trabajador' => $histories['NT-ACTIVO-CG']])
            ->call('selectSection', 'historial-laboral')
            ->assertSee('Salario base')
            ->assertSee('1000');
        $this->actingAs($user)->getJson('/api/historial-trabajadores')
            ->assertOk()
            ->assertJsonPath('0.salario_base', '1000.00')
            ->assertJsonPath('0.trabajador.curp', $histories['NT-ACTIVO-CG']->curp);
        foreach (['create', 'update', 'delete'] as $action) {
            UserPermission::query()->create([
                'user_id' => $user->id,
                'module' => 'historial_laboral',
                'action' => $action,
                'allowed' => true,
            ]);
            $this->assertFalse($user->fresh()->canAccess('historial_laboral', $action));
        }
        $currentHistory = HistorialTrabajador::query()
            ->where('trabajador_id', $histories['NT-ACTIVO-CG']->id)
            ->latest('fecha_inicio')
            ->firstOrFail();
        $this->actingAs($user)->patchJson("/api/historial-trabajadores/{$currentHistory->id}", [
            'salario_base' => 99999,
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/historial-trabajadores/{$currentHistory->id}")
            ->assertForbidden();
    }

    public function test_worker_tabs_use_latest_effective_history_and_keep_incapacitated_workers_active(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();
        $organization = GerenciaTrabajador::query()->create(['nombre' => 'Operación']);
        $department = Departamento::query()->create(['nombre' => 'Campo']);
        $position = Puesto::query()->create(['nombre' => 'Técnico']);
        $obra = Obra::query()->create(['nombre' => 'Obra laboral']);
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);

        $createHistory = function (Trabajador $worker, string $start, ?string $end, bool $active) use (
            $organization,
            $department,
            $position,
            $obra,
            $gerencia,
        ): void {
            HistorialTrabajador::query()->create([
                'trabajador_id' => $worker->id,
                'gerencia_id' => $gerencia->id,
                'gerencia_trabajador_id' => $organization->id,
                'departamento_id' => $department->id,
                'puesto_id' => $position->id,
                'obra_id' => $obra->id,
                'fecha_inicio' => $start,
                'fecha_fin' => $end,
                'salario_base' => 1000,
                'salario_diario' => 100,
                'registro_patronal' => 'RP-TABS',
                'activo' => $active,
            ]);
        };

        $active = Trabajador::factory()->create(['nt' => 'NT-ACTIVO-TAB']);
        $createHistory($active, today()->subDays(100)->toDateString(), today()->subDays(50)->toDateString(), false);
        $createHistory($active, today()->subDays(20)->toDateString(), null, true);

        $incapacitated = Trabajador::factory()->create([
            'nt' => 'NT-INCAP-TAB',
            'curp' => 'CGCURP000000000001',
        ]);
        $createHistory($incapacitated, today()->subDays(10)->toDateString(), null, true);
        Incapacidad::query()->create([
            'trabajador_id' => $incapacitated->id,
            'tipo' => 'Enfermedad general',
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_termino' => today()->addDays(3)->toDateString(),
        ]);

        $terminated = Trabajador::factory()->create(['nt' => 'NT-BAJA-TAB']);
        $createHistory($terminated, today()->subDays(30)->toDateString(), today()->subDay()->toDateString(), true);

        $newestInactive = Trabajador::factory()->create(['nt' => 'NT-MOVIMIENTO-INACTIVO']);
        $createHistory($newestInactive, today()->subDays(90)->toDateString(), null, true);
        $createHistory($newestInactive, today()->subDays(5)->toDateString(), null, false);

        $noHistory = Trabajador::factory()->create(['nt' => 'NT-SIN-HISTORIAL']);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'trabajadores')
            ->assertSee('NT-ACTIVO-TAB')
            ->assertSee('NT-INCAP-TAB')
            ->assertSee('Incapacitado')
            ->assertDontSee('NT-BAJA-TAB')
            ->assertDontSee('NT-MOVIMIENTO-INACTIVO')
            ->assertDontSee('NT-SIN-HISTORIAL')
            ->assertSee(route('consulta-global.trabajadores.expediente', $incapacitated->id))
            ->set('search', $incapacitated->curp)
            ->assertSee('NT-INCAP-TAB');

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'trabajadores')
            ->call('setWorkerStatusTab', 'inactivos')
            ->assertSee('NT-BAJA-TAB')
            ->assertSee('NT-MOVIMIENTO-INACTIVO')
            ->assertSee('NT-SIN-HISTORIAL')
            ->assertDontSee('NT-ACTIVO-TAB')
            ->assertDontSee('NT-INCAP-TAB')
            ->assertSee('Sin relación laboral vigente')
            ->assertSee(route('consulta-global.trabajadores.expediente', $terminated->id))
            ->set('search', $noHistory->curp)
            ->assertSee('NT-SIN-HISTORIAL');
    }

    public function test_equipment_and_epp_directories_and_equipment_file_are_read_only(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();
        Storage::fake('public');
        $photoPath = 'equipos/fotos/equipo-global.png';
        Storage::disk('public')->put($photoPath, 'test image content');
        $obra = Obra::query()->create(['nombre' => 'Obra Consulta']);
        $equipment = EquipoElectronico::unguarded(fn (): EquipoElectronico => EquipoElectronico::query()->create([
            'obra_id' => $obra->id,
            'act_ina' => 'Activo',
            'marca' => 'Marca',
            'modelo' => 'Modelo',
            'no_serie' => 'SERIE-CG-01',
            'procesador' => 'CPU',
            'color' => 'Negro',
            'hd' => '500 GB',
            'ram' => '16 GB',
            'os' => 'Sistema',
            'fecha_alta' => today()->toDateString(),
            'funcionalidad' => 'Funcional',
            'costos' => 99999,
            'tipo_dispositivo' => 'Laptop',
            'estatus' => 'Disponible',
            'foto' => $photoPath,
        ]));
        $equipmentWithoutPhoto = EquipoElectronico::unguarded(fn (): EquipoElectronico => EquipoElectronico::query()->create([
            'obra_id' => $obra->id,
            'act_ina' => 'Activo',
            'marca' => 'Marca sin foto',
            'modelo' => 'Modelo',
            'no_serie' => 'SERIE-CG-02',
            'procesador' => 'CPU',
            'color' => 'Negro',
            'hd' => '500 GB',
            'ram' => '16 GB',
            'os' => 'Sistema',
            'fecha_alta' => today()->toDateString(),
            'funcionalidad' => 'Funcional',
            'costos' => 100,
            'tipo_dispositivo' => 'Monitor',
            'estatus' => 'Disponible',
            'foto' => 'equipos/fotos/no-existe.png',
        ]));
        EquipoSeguridad::query()->create([
            'tipo_epp' => 'Casco de prueba',
            'talla_zapatos' => '',
            'talla_overol' => '',
            'talla_camisa' => '',
            'talla_pantalon' => '',
            'talla_chaleco' => '',
            'fecha' => today()->toDateString(),
        ]);

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'equipos')
            ->assertSee('SERIE-CG-01')
            ->assertSee('Ver expediente')
            ->assertSee(asset('storage/'.$photoPath), false)
            ->assertSee('Sin fotografía');

        $this->actingAs($user)->get(route('consulta-global.equipos.show', $equipment))
            ->assertOk()
            ->assertSee('Expediente de equipo')
            ->assertSee('SERIE-CG-01')
            ->assertSee(asset('storage/'.$photoPath), false)
            ->assertDontSee('99999');
        $this->actingAs($user)->get(route('consulta-global.equipos.show', $equipmentWithoutPhoto))
            ->assertOk()
            ->assertSee('Sin fotografía');

        Livewire::actingAs($user)->test(Inicio::class)
            ->call('openSection', 'seguridad-epp')
            ->assertSee('Casco de prueba')
            ->assertDontSee('Registrar')
            ->assertDontSee('Asignar');
    }

    public function test_global_expediente_displays_personal_and_sensitive_read_only_records(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();
        Storage::fake('public');
        $photoPath = 'trabajadores/fotos/nt-cg-sensible.jpg';
        Storage::disk('public')->put($photoPath, 'test worker photo');
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-CG-SENSIBLE',
            'foto_path' => $photoPath,
        ]);
        $psychology = Psicologia::query()->create([
            'trabajador_id' => $worker->id,
            'inteligencia' => 'Resultado psicológico reservado',
            'niveles_da' => 'Adecuado',
            'personalidad' => 'Evaluación',
            'competencias' => 'Competencias',
            'niveles_dan' => 'no',
            'comportamiento' => 'Regular',
            'fecha_eval' => today()->toDateString(),
        ]);
        $clinical = Clinico::query()->create([
            'trabajador_id' => $worker->id,
            'tipo_examen' => 'Periódico',
            'fecha_evaluacion' => today()->toDateString(),
            'peso' => 70,
            'talla' => 1.7,
            'imc' => 24.2,
            'tas' => '120',
            'tad' => '80',
            'glucosa' => 90,
            'colesterol' => 180,
            'trigliceridos' => 100,
            'urea' => 25,
            'hemoglobina' => 14,
            'usa_lentes' => false,
            'disminucion_visual' => false,
            'alergias' => false,
            'descripcion_caso' => false,
            'apto_ta' => true,
            'apto_er' => true,
            'apto_ec' => true,
            'apto_cm' => true,
            'apto_v' => true,
            'apto_cs' => true,
            'descripcion' => 'Detalle clínico reservado',
        ]);
        $reports = app(ReportesService::class);
        Livewire::actingAs($user)->test(Inicio::class)
            ->assertDontSee('Resultado psicológico reservado')
            ->assertDontSee('Detalle clínico reservado');
        Livewire::actingAs($user)->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->assertSee('Evaluaciones psicológicas')
            ->assertSee('Evaluaciones clínicas')
            ->assertSee('CURP')
            ->assertSee($worker->curp)
            ->assertSee(asset('storage/'.$photoPath), false)
            ->assertDontSee('Editar información');

        $this->assertTrue($user->canAccess('estado_laboral', 'view'));
        $this->assertTrue($user->canAccess('datos_personales', 'view'));
        $this->assertTrue($user->canAccess('historial_laboral', 'view'));
        $this->assertTrue($user->canAccess('clinicos', 'view'));
        $this->assertTrue($user->canAccess('psicologias', 'view'));
        $this->assertTrue($user->canAccess('evaluaciones_agregadas', 'view'));
        $this->assertTrue($user->canAccess('trabajadores', 'view'));
        $this->assertTrue($user->can('viewAny', Clinico::class));
        $this->assertTrue($user->can('view', $clinical));
        $this->assertTrue($user->can('viewAny', Psicologia::class));
        $this->assertTrue($user->can('view', $psychology));
        foreach (['create', 'update', 'delete'] as $action) {
            $this->assertFalse($user->canAccess('trabajadores', $action));
        }

        $this->assertArrayHasKey('sistemas.inventario-equipos', $reports->availableReports($user));
        $this->assertArrayHasKey('psicologia.evaluaciones', $reports->availableReports($user));
        $this->assertArrayHasKey('laboratorio.evaluaciones', $reports->availableReports($user));
        $this->assertArrayNotHasKey('admin.usuarios', $reports->availableReports($user));
        foreach (['psicologia', 'laboratorio', 'nominas', 'vacaciones'] as $removedSection) {
            Livewire::actingAs($user)->test(Inicio::class)
                ->call('openSection', $removedSection)
                ->assertStatus(404);
        }

        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'clinicos',
            'action' => 'view',
            'allowed' => false,
        ]);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'psicologias',
            'action' => 'view',
            'allowed' => false,
        ]);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'contactos_emergencia',
            'action' => 'view',
            'allowed' => true,
        ]);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'contactos_emergencia',
            'action' => 'create',
            'allowed' => true,
        ]);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'trabajadores',
            'action' => 'create',
            'allowed' => true,
        ]);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'trabajadores',
            'action' => 'update',
            'allowed' => true,
        ]);
        UserPermission::query()->create([
            'user_id' => $user->id,
            'module' => 'trabajadores',
            'action' => 'delete',
            'allowed' => true,
        ]);

        $this->assertTrue($user->fresh()->canAccess('clinicos', 'view'));
        $this->assertTrue($user->fresh()->canAccess('psicologias', 'view'));
        foreach (['clinicos', 'psicologias'] as $module) {
            foreach (['create', 'update', 'delete'] as $action) {
                UserPermission::query()->create([
                    'user_id' => $user->id,
                    'module' => $module,
                    'action' => $action,
                    'allowed' => true,
                ]);
                $this->assertFalse($user->fresh()->canAccess($module, $action));
            }
        }
        foreach (['create', 'update', 'delete'] as $action) {
            $this->assertFalse($user->fresh()->canAccess('trabajadores', $action));
        }

        $this->assertFalse($user->fresh()->canAccess('contactos_emergencia', 'create'));
        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('editInformation')
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'evaluaciones-psicologicas')
            ->assertSee('Evaluaciones psicológicas')
            ->assertSee('Ver evaluación')
            ->call('openPsychologicalEvaluation', $psychology->id)
            ->assertSee('Resultado psicológico reservado')
            ->assertSee('NT-CG-SENSIBLE')
            ->assertSee(today()->format('d/m/Y'));
        Livewire::actingAs($user)
            ->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'evaluaciones-clinicas')
            ->assertSee('Evaluaciones clínicas')
            ->assertSee('Ver evaluación')
            ->assertDontSee('Detalle clínico reservado')
            ->call('openClinicalEvaluation', $clinical->id)
            ->assertSee('Detalle clínico reservado')
            ->assertSee('Regresar a Consulta Global')
            ->assertSee('Glucosa')
            ->assertSee('90')
            ->assertSee(today()->format('d/m/Y'));
        Livewire::actingAs($user)->test(\App\Livewire\Reportes\Generador::class)
            ->assertSee('Reportes')
            ->assertSee('Regresar a Consulta Global')
            ->assertSee(route('consulta-global.inicio'), false)
            ->call('downloadPdf')
            ->assertFileDownloaded();
    }

    public function test_global_expediente_policies_grant_scoped_reads_without_write_actions(): void
    {
        $this->seed();
        $user = $this->consultaGlobalUser();
        $resources = [
            'trabajadores' => Trabajador::class,
            'informacion_personal' => \App\Models\InformacionPersonal::class,
            'domicilios' => \App\Models\Domicilio::class,
            'contactos_emergencia' => \App\Models\ContactoEmergencia::class,
            'escolaridades' => \App\Models\Escolaridad::class,
            'dependientes_familiares' => \App\Models\DependienteFamiliar::class,
            'historial_laboral' => HistorialTrabajador::class,
            'contratos' => \App\Models\Contrato::class,
            'vacaciones' => \App\Models\Vacacion::class,
            'incapacidades' => Incapacidad::class,
            'cursos' => \App\Models\Curso::class,
            'sanciones' => \App\Models\Sancion::class,
            'clinicos' => Clinico::class,
            'psicologias' => Psicologia::class,
            'equipos_asignados' => \App\Models\EquipoAsignado::class,
            'epp_asignados' => \App\Models\EppAsignado::class,
            'datos_epp_trs' => \App\Models\DatosEppTr::class,
        ];

        foreach ($resources as $module => $model) {
            $record = new $model();
            $this->assertTrue($user->can('viewAny', $model), "{$module} viewAny is denied.");
            $this->assertTrue($user->can('view', $record), "{$module} view is denied.");
            $this->assertFalse($user->can('create', $model), "{$module} create is allowed.");
            $this->assertFalse($user->can('update', $record), "{$module} update is allowed.");
            $this->assertFalse($user->can('delete', $record), "{$module} delete is allowed.");
            $this->assertFalse($user->can('restore', $record), "{$module} restore is allowed.");
            $this->assertFalse($user->can('forceDelete', $record), "{$module} forceDelete is allowed.");
        }

        $this->assertFalse($user->canAccess('usuarios', 'view'));

        $laboratorioUser = $this->userInGerencia('Laboratorio', User::TIPO_CONSULTA);
        $this->assertTrue($laboratorioUser->can('viewAny', Clinico::class));
        $this->assertFalse($laboratorioUser->can('viewAny', Psicologia::class));
    }

    private function consultaGlobalUser(): User
    {
        return $this->userInGerencia(Gerencia::CONSULTA_GLOBAL, User::TIPO_CONSULTA);
    }

    private function userInGerencia(string $gerenciaName, string $roleName = User::TIPO_ADMINISTRADOR): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);
        $role = TipoUsuarioCh::query()->firstOrCreate(['nombre' => $roleName]);

        return User::factory()->create([
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }
}
