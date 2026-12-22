<?php

namespace Tests\Feature;

use App\Livewire\Trabajadores\Expediente;
use App\Models\Clinico;
use App\Models\DatosEppTr;
use App\Models\EquipoSeguridad;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\EppAsignado;
use App\Models\Empresa;
use App\Models\EstadoCivil;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador;
use App\Models\InventarioEpp;
use App\Models\MovimientoAfiliatorio;
use App\Models\Parentesco;
use App\Models\Departamento;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\TipoSangre;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TrabajadorExpedienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_unknown_worker_cannot_open_an_expediente(): void
    {
        $trabajador = Trabajador::factory()->create();
        $this->get(route('trabajadores.expediente', $trabajador))
            ->assertRedirect(route('login'));

        $unauthorizedUser = User::factory()->create();
        $this->actingAs($unauthorizedUser)
            ->get(route('trabajadores.expediente', $trabajador))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->get('/trabajadores/999999/expediente')
            ->assertNotFound();
    }

    public function test_expediente_shows_worker_header_and_only_authorized_navigation(): void
    {
        $trabajador = Trabajador::factory()->create([
            'nt' => 'NT-EXP-100',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Ramírez',
            'apellido_materno' => 'López',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'contratos' => ['view'],
        ]);

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', $trabajador))
            ->assertOk()
            ->assertSee('NT-EXP-100');

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->assertSee('NT-EXP-100')
            ->assertSee('Ana Ramírez López')
            ->assertSee('CURP')
            ->assertSee('Datos generales')
            ->assertSee('Contratos')
            ->assertDontSee('Información personal')
            ->assertDontSee('Domicilio');
    }

    public function test_expediente_distinguishes_organizational_and_legacy_history_gerencias(): void
    {
        $department = Departamento::query()->create(['nombre' => 'Departamento expediente']);
        $obra = Obra::query()->create(['nombre' => 'Obra expediente']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto expediente']);
        $organizationalGerencia = GerenciaTrabajador::query()->create([
            'nombre' => 'Gerencia CAVI organizacional',
        ]);
        $organizationalWorker = Trabajador::factory()->create();
        $organizationalWorker->historialLaboral()->create([
            'departamento_id' => $department->id,
            'obra_id' => $obra->id,
            'puesto_id' => $puesto->id,
            'gerencia_trabajador_id' => $organizationalGerencia->id,
            'fecha_inicio' => today()->subDay()->toDateString(),
            'salario_base' => '18000',
            'salario_diario' => '600',
            'registro_patronal' => 'REG-ORG-001',
            'activo' => true,
        ]);

        $legacyGerencia = Gerencia::query()->create(['nombre' => 'Gerencia histórica previa']);
        $legacyWorker = Trabajador::factory()->create();
        $legacyWorker->historialLaboral()->create([
            'departamento_id' => $department->id,
            'obra_id' => $obra->id,
            'puesto_id' => $puesto->id,
            'gerencia_id' => $legacyGerencia->id,
            'fecha_inicio' => today()->subDay()->toDateString(),
            'salario_base' => '18000',
            'salario_diario' => '600',
            'registro_patronal' => 'REG-LEG-001',
            'activo' => true,
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'historial_laboral' => ['view'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $organizationalWorker])
            ->call('selectSection', 'historial-laboral')
            ->assertSee('Gerencia organizacional')
            ->assertSee('Gerencia CAVI organizacional');

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $legacyWorker])
            ->call('selectSection', 'historial-laboral')
            ->assertSee('Gerencia organizacional')
            ->assertSee('Gerencia histórica previa');

        $withoutHistoryPermission = $this->userWithRole(User::TIPO_CONSULTA, 'Sistemas');
        Livewire::actingAs($withoutHistoryPermission)
            ->test(Expediente::class, ['trabajador' => $organizationalWorker])
            ->assertDontSee('Gerencia CAVI organizacional')
            ->assertDontSee('REG-ORG-001')
            ->assertDontSee('18000.00');
    }

    public function test_worker_without_section_view_permission_cannot_open_that_section(): void
    {
        $trabajador = Trabajador::factory()->create();
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'informacion_personal' => ['create'],
        ]);
        $trabajador->informacionPersonal()->create([
            'estado_civil_id' => EstadoCivil::factory()->create()->id,
            'celular' => '5551234567',
        ]);

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->assertDontSee('Evaluaciones clínicas');

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->assertDontSee('Información personal')
            ->assertDontSee('5551234567');

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', ['trabajador' => $trabajador, 'seccion' => 'informacion-personal']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $trabajador,
                'seccion' => 'evaluaciones-clinicas',
                'evaluacion' => 1,
            ]))
            ->assertForbidden();
    }

    public function test_clinical_evaluation_detail_shows_all_recorded_fields_for_authorized_users(): void
    {
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-CLINICAL-DETAIL',
            'nombre' => 'Elena',
            'apellido_paterno' => 'Mora',
            'curp' => 'MORA900101MCHXXX01',
        ]);
        $evaluation = $worker->evaluacionesClinicas()->create([
            'tipo_examen' => 'Ingreso',
            'fecha_evaluacion' => '2026-04-03',
            'peso' => '68.50',
            'talla' => '172.00',
            'imc' => '23.12',
            'tas' => '118',
            'tad' => '79',
            'glucosa' => '99.50',
            'colesterol' => '188.10',
            'trigliceridos' => '101.20',
            'urea' => '26.30',
            'hemoglobina' => '13.80',
            'usa_lentes' => true,
            'disminucion_visual' => false,
            'alergias' => false,
            'tipo_alergias' => null,
            'caso_especial' => 'Caso registrado',
            'descripcion_caso' => true,
            'apto_ta' => true,
            'apto_er' => false,
            'apto_ec' => true,
            'apto_cm' => false,
            'apto_v' => true,
            'apto_cs' => false,
            'radiografia' => 'Texto de radiografía registrado',
            'descripcion' => 'Descripción clínica registrada',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'clinicos' => ['view'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'evaluaciones-clinicas')
            ->assertSee('Evaluaciones clínicas')
            ->assertSee('03/04/2026')
            ->assertSee('Ingreso')
            ->assertSee('Ver evaluación')
            ->call('openClinicalEvaluation', $evaluation->id)
            ->assertSee('NT-CLINICAL-DETAIL')
            ->assertSee('MORA900101MCHXXX01')
            ->assertSee('Elena Mora')
            ->assertSee('Datos de evaluación')
            ->assertSee('Mediciones registradas')
            ->assertSee('Resultados de laboratorio registrados')
            ->assertSee('Indicadores y datos registrados')
            ->assertSee('Aptitudes registradas')
            ->assertSee('Estudios y descripción registrados')
            ->assertSee('Tipo de examen')
            ->assertSee('Fecha de evaluación')
            ->assertSee('Peso')
            ->assertSee('Talla')
            ->assertSee('IMC')
            ->assertSee('TAS')
            ->assertSee('TAD')
            ->assertSee('Glucosa')
            ->assertSee('Colesterol')
            ->assertSee('Triglicéridos')
            ->assertSee('Urea')
            ->assertSee('Hemoglobina')
            ->assertSee('Usa lentes')
            ->assertSee('Disminución visual')
            ->assertSee('Alergias')
            ->assertSee('Tipo de alergias')
            ->assertSee('Caso especial')
            ->assertSee('Descripción del caso (indicador)')
            ->assertSee('Apto TA')
            ->assertSee('Apto ER')
            ->assertSee('Apto EC')
            ->assertSee('Apto CM')
            ->assertSee('Apto V')
            ->assertSee('Apto CS')
            ->assertSee('Radiografía')
            ->assertSee('Descripción')
            ->assertSee('68.50')
            ->assertSee('172.00')
            ->assertSee('23.12')
            ->assertSee('118')
            ->assertSee('79')
            ->assertSee('99.50')
            ->assertSee('188.10')
            ->assertSee('101.20')
            ->assertSee('26.30')
            ->assertSee('13.80')
            ->assertSee('Usa lentes')
            ->assertSee('Sí')
            ->assertSee('No')
            ->assertSee('Tipo de alergias')
            ->assertSee('Caso registrado')
            ->assertSee('Descripción del caso (indicador)')
            ->assertSee('Texto de radiografía registrado')
            ->assertSee('Descripción clínica registrada')
            ->assertSee('03/04/2026')
            ->assertSee('—');

        $this->assertDatabaseCount('clinicos', 1);
        $this->assertDatabaseCount('trabajadors', 1);
    }

    public function test_clinical_section_uses_existing_policy_and_can_open_selected_record_from_safe_query_parameters(): void
    {
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-CLINICAL-URL',
            'foto_path' => null,
        ]);
        $evaluation = $worker->evaluacionesClinicas()->create([
            'tipo_examen' => 'Periódico',
            'fecha_evaluacion' => '2026-11-26',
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
            'descripcion_caso' => false,
            'apto_ta' => true,
            'apto_er' => true,
            'apto_ec' => true,
            'apto_cm' => true,
            'apto_v' => true,
            'apto_cs' => true,
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'clinicos' => ['view'],
        ]);

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'seccion' => 'evaluaciones-clinicas',
                'origen' => 'laboratorio',
                'evaluacion' => $evaluation->id,
            ]))
            ->assertOk()
            ->assertSee('Evaluación clínica #'.$evaluation->id)
            ->assertSee('26/11/2026')
            ->assertSee('Sin fotografía')
            ->assertSee(route('laboratorio.inicio'));

        $otherWorker = Trabajador::factory()->create();
        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $otherWorker,
                'seccion' => 'evaluaciones-clinicas',
                'evaluacion' => $evaluation->id,
            ]))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('trabajadores.expediente', [
                'trabajador' => $worker,
                'origen' => 'https://example.invalid',
            ]))
            ->assertOk()
            ->assertSee(route('trabajadores.index'))
            ->assertDontSee('example.invalid');
    }

    public function test_one_to_one_sections_show_empty_state_and_create_option_only_when_allowed(): void
    {
        $trabajador = Trabajador::factory()->create();
        $estadoCivil = EstadoCivil::factory()->create(['nombre' => 'Soltero']);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'informacion_personal' => ['view', 'create'],
            'domicilios' => ['view'],
        ]);

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->call('selectSection', 'informacion-personal')
            ->assertSee('No hay información registrada.')
            ->assertSee('Registrar información')
            ->assertDontSee('Agregar (próximamente)')
            ->call('editInformation')
            ->set('editForm.estado_civil_id', $estadoCivil->id)
            ->call('saveInformation')
            ->assertHasNoErrors();

        $this->assertSame(1, $trabajador->informacionPersonal()->count());

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->call('selectSection', 'domicilio')
            ->assertSee('No hay información registrada.')
            ->assertDontSee('Registrar información');
    }

    public function test_existing_one_to_one_section_shows_its_data_and_update_option(): void
    {
        $trabajador = Trabajador::factory()->create();
        $estadoCivil = EstadoCivil::factory()->create(['nombre' => 'Soltero']);
        $trabajador->informacionPersonal()->create([
            'estado_civil_id' => $estadoCivil->id,
            'celular' => '5559876543',
            'correo' => 'ana@example.test',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'informacion_personal' => ['view', 'update'],
        ]);

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->call('selectSection', 'informacion-personal')
            ->assertSee('Soltero')
            ->assertSee('5559876543')
            ->assertSee('Editar información')
            ->assertDontSee('Agregar (próximamente)');
    }

    public function test_existing_one_to_one_section_hides_edit_option_without_update_permission(): void
    {
        $trabajador = Trabajador::factory()->create();
        $estadoCivil = EstadoCivil::factory()->create();
        $trabajador->informacionPersonal()->create([
            'estado_civil_id' => $estadoCivil->id,
            'celular' => '5551234567',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'informacion_personal' => ['view'],
        ]);

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->call('selectSection', 'informacion-personal')
            ->assertSee('5551234567')
            ->assertDontSee('Editar (próximamente)')
            ->assertDontSee('Agregar (próximamente)');
    }

    public function test_has_many_sections_show_record_ids_and_pagination(): void
    {
        $trabajador = Trabajador::factory()->create();
        $oldestContract = $trabajador->contratos()->create([
            'tipo' => 'Indeterminado',
            'fecha_inicio' => '2026-01-01',
            'fecha_termino' => '2026-12-31',
        ]);
        $latestContract = null;
        foreach (range(1, 10) as $number) {
            $latestContract = $trabajador->contratos()->create([
                'tipo' => "Temporal {$number}",
                'fecha_inicio' => '2026-02-01',
                'fecha_termino' => '2026-11-30',
            ]);
        }
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'contratos' => ['view'],
        ]);

        $component = Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $trabajador])
            ->call('selectSection', 'contratos')
            ->assertSee('Temporal 10')
            ->assertDontSee('Indeterminado')
            ->assertSee('Término')
            ->assertDontSee('>ID<');

        $component->call('gotoPage', 2)
            ->assertSee('Indeterminado')
            ->assertDontSee('Temporal 10');
    }

    public function test_nominas_worker_expediente_shows_affiliation_movement_cards_and_history(): void
    {
        $workerCompany = Empresa::query()->create([
            'razon_social' => 'Empresa actual de prueba',
            'rfc' => 'EAC010101ABC',
            'dom_fiscal' => 'Domicilio actual',
        ]);
        $historicalCompany = Empresa::query()->create([
            'razon_social' => 'Empresa histórica del movimiento',
            'rfc' => 'EHM010101ABC',
            'dom_fiscal' => 'Domicilio histórico',
        ]);
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-NOMINAS-MOV-01',
            'nombre' => 'Trabajador',
            'apellido_paterno' => 'De Prueba',
            'empresa_id' => $workerCompany->id,
        ]);

        foreach (range(0, 10) as $daysAgo) {
            $worker->movimientosAfiliatorios()->create([
                'empresa_id' => $historicalCompany->id,
                'tipo' => $daysAgo % 2 === 0 ? 'Alta' : 'Baja',
                'fecha_movimiento' => today()->subDays($daysAgo)->toDateString(),
                'registro_patronal' => 'RP-NOM-'.$daysAgo,
                'salario' => '1500.00',
                'observaciones' => 'Dato histórico reservado',
            ]);
        }

        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Nóminas');
        $component = Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'movimientos-afiliatorios')
            ->assertSee('Movimientos afiliatorios')
            ->assertSee('Movimiento afiliatorio: Alta')
            ->assertSee('NT del trabajador')
            ->assertSee('NT-NOMINAS-MOV-01')
            ->assertSee('Trabajador De Prueba')
            ->assertSee('Empresa histórica del movimiento')
            ->assertDontSee('Empresa actual de prueba')
            ->assertSee('Registro patronal')
            ->assertSee('Fecha del movimiento')
            ->assertSee('RP-NOM-0')
            ->assertDontSee('RFC')
            ->assertDontSee('Salario')
            ->assertDontSee('Observaciones')
            ->assertDontSee('Editar')
            ->assertDontSee('<table', false);

        $html = $component->html();
        $movementCardsHtml = substr($html, strpos($html, 'NT del trabajador'));
        $this->assertStringNotContainsString('overflow-x-auto', $movementCardsHtml);
        $this->assertSame(10, substr_count($html, '<article'));
        $this->assertStringContainsString('lg:grid-cols-2', $html);
        $this->assertStringContainsString('bg-emerald-100', $html);
        $this->assertStringContainsString('bg-rose-100', $html);

        $component->call('gotoPage', 2)
            ->assertSee('RP-NOM-10')
            ->assertSee('Empresa histórica del movimiento');
    }

    public function test_nominas_worker_expediente_shows_empty_affiliation_movement_state(): void
    {
        $worker = Trabajador::factory()->create();
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Nóminas');

        Livewire::actingAs($user)
            ->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'movimientos-afiliatorios')
            ->assertSee('No hay movimientos afiliatorios registrados')
            ->assertDontSee('<article', false);
    }

    public function test_recruitment_directory_links_back_to_recruitment_and_keeps_new_worker_action(): void
    {
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Reclutamiento');

        $response = $this->actingAs($user)->get(route('trabajadores.index'));

        $response->assertOk()
            ->assertSee(route('reclutamiento.inicio'), false)
            ->assertSee('Regresar a Reclutamiento')
            ->assertSee('Nuevo trabajador');

        Livewire::actingAs($user)->test(\App\Livewire\Trabajadores\Index::class)
            ->call('startNewWorker')
            ->assertSet('wizardOpen', true);
    }

    public function test_other_gerencias_return_to_their_own_start_and_expediente_back_stays_in_directory(): void
    {
        $user = $this->userWithRole(User::TIPO_CONSULTA, 'Sistemas');
        $trabajador = Trabajador::factory()->create();

        $this->actingAs($user)->get(route('trabajadores.index'))
            ->assertOk()
            ->assertSee(route('inicio'), false)
            ->assertDontSee(route('reclutamiento.inicio'), false);

        $this->actingAs($user)->get(route('trabajadores.expediente', $trabajador))
            ->assertOk()
            ->assertSee(route('trabajadores.index'), false)
            ->assertDontSee(route('reclutamiento.inicio'), false);
    }

    public function test_general_section_shows_current_place_text_and_valid_or_missing_photo(): void
    {
        Storage::fake('public');
        $photoPath = 'trabajadores/fotos/worker.jpg';
        Storage::disk('public')->put($photoPath, 'photo');
        $worker = Trabajador::factory()->create([
            'lugar_nacimiento' => 'Sombrerete, Zac.',
            'foto_path' => $photoPath,
        ]);
        $user = $this->userWithPermissions(['trabajadores' => ['view']]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->assertSee('Sombrerete, Zac.')
            ->assertSee('Tipo de sangre')
            ->assertSee(asset('storage/'.$photoPath), false)
            ->assertSee('this.nextElementSibling.hidden = false', false)
            ->assertDontSee('lugarNacimiento');

        Storage::disk('public')->delete($photoPath);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker->fresh()])
            ->assertSee('Sin fotografía');

        $workerWithoutPhoto = Trabajador::factory()->create(['foto_path' => null]);
        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $workerWithoutPhoto])
            ->assertSee('Sin fotografía');
    }

    public function test_photo_url_uses_the_application_host_instead_of_the_filesystem_url(): void
    {
        Storage::fake('public');
        $photoPath = 'trabajadores/fotos/worker.jpg';
        Storage::disk('public')->put($photoPath, 'photo');
        $worker = Trabajador::factory()->create(['foto_path' => $photoPath]);
        $user = $this->userWithPermissions(['trabajadores' => ['view']]);

        app('url')->forceRootUrl('https://piic.example.test');

        try {
            Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
                ->assertSee('http://piic.example.test/storage/'.$photoPath, false)
                ->assertDontSee('http://localhost/storage/'.$photoPath, false);
        } finally {
            app('url')->forceRootUrl(null);
        }
    }

    public function test_each_worker_expediente_uses_its_own_photo_path(): void
    {
        Storage::fake('public');
        $firstPhotoPath = 'trabajadores/fotos/first-worker.png';
        $secondPhotoPath = 'trabajadores/fotos/second-worker.png';
        Storage::disk('public')->put($firstPhotoPath, 'first photo');
        Storage::disk('public')->put($secondPhotoPath, 'second photo');
        $firstWorker = Trabajador::factory()->create(['foto_path' => $firstPhotoPath]);
        $secondWorker = Trabajador::factory()->create(['foto_path' => $secondPhotoPath]);
        $user = $this->userWithPermissions(['trabajadores' => ['view']]);

        Storage::disk('public')->assertExists($firstPhotoPath);
        Storage::disk('public')->assertExists($secondPhotoPath);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $firstWorker])
            ->assertSee(asset('storage/'.$firstPhotoPath), false)
            ->assertDontSee(asset('storage/'.$secondPhotoPath), false);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $secondWorker])
            ->assertSee(asset('storage/'.$secondPhotoPath), false)
            ->assertDontSee(asset('storage/'.$firstPhotoPath), false);
    }

    public function test_authorized_recruitment_can_see_wizard_sections_and_all_related_values(): void
    {
        $worker = Trabajador::factory()->create([
            'lugar_nacimiento' => 'Sombrerete, Zac.',
        ]);
        $status = EstadoCivil::factory()->create(['nombre' => 'Casado']);
        $worker->informacionPersonal()->create([
            'estado_civil_id' => $status->id,
            'nombre_conyuge' => 'Cónyuge Ejemplo',
            'celular' => '6141111111',
            'telefono' => '6142222222',
            'correo' => 'persona@example.test',
            'licencia_conducir' => true,
            'tipo_licencia' => 'Chofer',
        ]);
        $worker->domicilio()->create([
            'direccion' => 'Calle Uno',
            'colonia' => 'Centro',
            'municipio' => 'Zacatecas',
            'cp' => '98000',
        ]);
        $parentesco = Parentesco::query()->create(['nombre' => 'Madre']);
        $worker->contactosEmergencia()->create([
            'parentesco_id' => $parentesco->id,
            'emergencia_c' => 'Contacto de emergencia',
            'telefono_emergencia' => '6143333333',
        ]);
        $worker->escolaridades()->create([
            'escolaridad' => 'Licenciatura',
            'profesion' => 'Ingeniería',
            'doc_profecion' => 'Título',
            'matricula_cp' => 'CED-123',
            'estudia' => 'no',
            'estudia_algo' => null,
            'becas_escolares' => null,
            'grado_escolar' => 'Titulado',
        ]);
        $worker->dependientesFamiliares()->create([
            'parentesco_id' => $parentesco->id,
            'nombre' => 'Dependiente',
            'apellido_paterno' => 'Ejemplo',
            'apellido_materno' => 'Uno',
            'sexo' => 'mujer',
            'curp' => 'ABCD120101HCHRRR01',
            'es_beneficiario' => true,
        ]);
        $worker->historialLaboral()->create([
            'gerencia_id' => Gerencia::query()->create(['nombre' => 'Reclutamiento'])->id,
            'departamento_id' => Departamento::query()->create(['nombre' => 'Atracción'])->id,
            'puesto_id' => Puesto::query()->create(['nombre' => 'Reclutador'])->id,
            'obra_id' => Obra::query()->create(['nombre' => 'Obra Zacatecas'])->id,
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000',
            'salario_diario' => '600',
            'registro_patronal' => 'REG-EXP-001',
            'activo' => true,
            'correo_laboral' => 'laboral@example.test',
        ]);
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Reclutamiento');

        $component = Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->assertSee('Datos generales')
            ->assertSee('Información personal')
            ->assertSee('Domicilio')
            ->assertSee('Contactos de emergencia')
            ->assertSee('Escolaridad')
            ->assertSee('Dependientes familiares')
            ->assertSee('Historial laboral');

        $component->call('selectSection', 'informacion-personal')
            ->assertSee('Casado')
            ->assertSee('Cónyuge Ejemplo')
            ->assertSee('Sí');

        $component->call('selectSection', 'domicilio')
            ->assertSee('Calle Uno')
            ->assertSee('98000');

        $component->call('selectSection', 'contactos-emergencia')
            ->assertSee('Madre')
            ->assertSee('Contacto de emergencia');

        $component->call('selectSection', 'escolaridad')
            ->assertSee('Título')
            ->assertSee('Matrícula / cédula')
            ->assertSee('No');

        $component->call('selectSection', 'dependientes-familiares')
            ->assertSee('ABCD120101HCHRRR01')
            ->assertSee('Sí');

        $component->call('selectSection', 'historial-laboral')
            ->assertSee('Reclutador')
            ->assertSee('Atracción')
            ->assertSee('Obra Zacatecas')
            ->assertSee('REG-EXP-001')
            ->assertSee('Situación laboral actual')
            ->assertSee('Historial de movimientos laborales')
            ->assertSee('Salario base')
            ->assertSee('Salario diario')
            ->assertSee('18000.00')
            ->assertSee('600.00')
            ->assertSee('laboral@example.test')
            ->assertSee('Activo')
            ->assertDontSee('>ID<');
    }

    public function test_authorized_edit_updates_worker_and_single_relations_and_enforces_worker_policy(): void
    {
        Storage::fake('public');
        $worker = Trabajador::factory()->create();
        $status = EstadoCivil::factory()->create(['nombre' => 'Soltero']);
        $worker->informacionPersonal()->create([
            'estado_civil_id' => $status->id,
            'celular' => '6140000000',
        ]);
        $worker->domicilio()->create([
            'direccion' => 'Inicial',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '31000',
        ]);
        $authorized = $this->userWithPermissions([
            'trabajadores' => ['view', 'update'],
            'informacion_personal' => ['view', 'update'],
            'domicilios' => ['view', 'update'],
        ]);

        $component = Livewire::actingAs($authorized)
            ->test(Expediente::class, ['trabajador' => $worker])
            ->assertSee('Editar información')
            ->call('editInformation')
            ->assertSet('editingInformation', true)
            ->assertSee('Número de trabajador')
            ->assertDontSee('Celular')
            ->assertDontSee('Dirección')
            ->set('editForm.nombre', 'Nombre actualizado')
            ->set('editForm.lugar_nacimiento', 'Sombrerete, Zac.')
            ->call('saveInformation')
            ->assertHasNoErrors()
            ->assertSet('editingInformation', false);

        $this->assertSame('Nombre actualizado', $worker->fresh()->nombre);
        $this->assertSame('Sombrerete, Zac.', $worker->fresh()->lugar_nacimiento);

        $component->call('editInformation')
            ->set('editForm.nombre', 'Este cambio se cancela')
            ->call('cancelInformationEdit')
            ->assertSet('editingInformation', false);
        $this->assertSame('Nombre actualizado', $worker->fresh()->nombre);

        $component->call('selectSection', 'informacion-personal')
            ->call('editInformation')
            ->assertSet('editingInformationSection', 'informacion-personal')
            ->assertSee('Celular')
            ->assertDontSee('Número de trabajador')
            ->assertDontSee('Dirección')
            ->set('editForm.celular', '6149999999')
            ->call('saveInformation')
            ->assertHasNoErrors();

        $component->call('selectSection', 'domicilio')
            ->call('editInformation')
            ->assertSet('editingInformationSection', 'domicilio')
            ->assertSee('Dirección')
            ->assertDontSee('Celular')
            ->set('editForm.direccion', 'Dirección actualizada')
            ->call('saveInformation')
            ->assertHasNoErrors();

        $this->assertSame('6149999999', $worker->fresh()->informacionPersonal->celular);
        $this->assertSame('Dirección actualizada', $worker->fresh()->domicilio->direccion);
        $this->assertSame(1, $worker->informacionPersonal()->count());
        $this->assertSame(1, $worker->domicilio()->count());

        $unauthorized = $this->userWithRole(User::TIPO_CONSULTA, 'Sistemas');
        Livewire::actingAs($unauthorized)->test(Expediente::class, ['trabajador' => $worker])
            ->assertDontSee('Editar información')
            ->call('editInformation')
            ->assertForbidden();

        Livewire::actingAs($unauthorized)->test(Expediente::class, ['trabajador' => $worker])
            ->set('editingInformation', true)
            ->set('editingInformationSection', 'datos-generales')
            ->call('saveInformation')
            ->assertForbidden();
    }

    public function test_recruitment_manager_can_edit_worker_information_without_granting_other_gerencias(): void
    {
        $worker = Trabajador::factory()->create();
        $status = EstadoCivil::factory()->create();
        $worker->informacionPersonal()->create(['estado_civil_id' => $status->id]);
        $worker->domicilio()->create([
            'direccion' => 'Inicial',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '31000',
        ]);
        $relationship = Parentesco::query()->create(['nombre' => 'Madre']);
        $contact = $worker->contactosEmergencia()->create([
            'parentesco_id' => $relationship->id,
            'emergencia_c' => 'Contacto inicial',
            'telefono_emergencia' => '6141111111',
        ]);
        $dependent = $worker->dependientesFamiliares()->create([
            'parentesco_id' => $relationship->id,
            'nombre' => 'Dependiente',
            'apellido_paterno' => 'Inicial',
            'apellido_materno' => null,
            'sexo' => 'mujer',
            'curp' => 'ABCD120101HCHRRR01',
            'es_beneficiario' => false,
        ]);
        $schooling = $worker->escolaridades()->create([
            'escolaridad' => 'Licenciatura',
            'profesion' => 'Ingeniería',
            'doc_profecion' => 'Título',
            'matricula_cp' => 'CED-123',
            'estudia' => 'no',
            'estudia_algo' => null,
            'becas_escolares' => null,
            'grado_escolar' => 'Titulado',
        ]);
        $recruitment = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Reclutamiento');
        $psychology = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Psicología');

        Livewire::actingAs($recruitment)->test(Expediente::class, ['trabajador' => $worker])
            ->assertSee('Editar información')
            ->call('editInformation')
            ->set('editForm.nombre', 'Ana actualizada')
            ->call('saveInformation')
            ->assertHasNoErrors();

        Livewire::actingAs($recruitment)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'contactos-emergencia')
            ->call('editRelatedRecord', $contact->id)
            ->set('relatedForm.emergencia_c', 'Contacto actualizado')
            ->call('saveRelatedRecord')
            ->assertHasNoErrors();

        Livewire::actingAs($recruitment)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'dependientes-familiares')
            ->call('editRelatedRecord', $dependent->id)
            ->set('relatedForm.nombre', 'Dependiente actualizado')
            ->call('saveRelatedRecord')
            ->assertHasNoErrors();

        Livewire::actingAs($recruitment)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'escolaridad')
            ->call('editRelatedRecord', $schooling->id)
            ->set('relatedForm.profesion', 'Ingeniería actualizada')
            ->call('saveRelatedRecord')
            ->assertHasNoErrors();

        $this->assertSame('Ana actualizada', $worker->fresh()->nombre);
        $this->assertSame(1, $worker->informacionPersonal()->count());
        $this->assertSame(1, $worker->domicilio()->count());
        $this->assertSame(1, $worker->contactosEmergencia()->count());
        $this->assertSame(1, $worker->dependientesFamiliares()->count());
        $this->assertSame(1, $worker->escolaridades()->count());
        $this->assertSame('Contacto actualizado', $contact->fresh()->emergencia_c);
        $this->assertSame('Dependiente actualizado', $dependent->fresh()->nombre);
        $this->assertSame('Ingeniería actualizada', $schooling->fresh()->profesion);
        $this->assertFalse($psychology->can('update', $worker));
        $this->assertFalse($psychology->can('update', new Clinico()));
        $this->assertFalse($psychology->can('update', $schooling));
    }

    public function test_expediente_edits_a_clinical_record_through_the_existing_laboratory_form(): void
    {
        $worker = Trabajador::factory()->create();
        $evaluation = $worker->evaluacionesClinicas()->create([
            'tipo_examen' => 'Ingreso',
            'fecha_evaluacion' => '2026-01-15',
            'peso' => 70,
            'talla' => 1.7,
            'imc' => 24.22,
            'tas' => '120',
            'tad' => '80',
            'glucosa' => 90,
            'colesterol' => 180,
            'trigliceridos' => 100,
            'urea' => 30,
            'hemoglobina' => 15,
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
        ]);
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Laboratorio');

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'evaluaciones-clinicas')
            ->call('editRecord', $evaluation->id)
            ->assertRedirect(route('laboratorio.inicio', [
                'editar_evaluacion' => $evaluation->id,
                'trabajador' => $worker->id,
                'desde_expediente' => 1,
            ]));

        Livewire::actingAs($user)
            ->withQueryParams([
                'editar_evaluacion' => $evaluation->id,
                'trabajador' => $worker->id,
                'desde_expediente' => 1,
            ])
            ->test(\App\Livewire\Laboratorio\Inicio::class)
            ->assertSet('editingEvaluationId', $evaluation->id)
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $this->assertSame(1, Clinico::query()->where('trabajador_id', $worker->id)->count());
        $this->assertDatabaseHas('clinicos', ['id' => $evaluation->id, 'trabajador_id' => $worker->id]);
    }

    public function test_history_movements_are_immutable_in_the_expediente_and_history_form(): void
    {
        $worker = Trabajador::factory()->create();
        $history = $worker->historialLaboral()->create([
            'gerencia_id' => Gerencia::query()->create(['nombre' => 'Reclutamiento'])->id,
            'departamento_id' => Departamento::query()->create(['nombre' => 'Atracción'])->id,
            'puesto_id' => Puesto::query()->create(['nombre' => 'Reclutador'])->id,
            'obra_id' => Obra::query()->create(['nombre' => 'Obra Zacatecas'])->id,
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => null,
            'salario_base' => '18000',
            'salario_diario' => '600',
            'registro_patronal' => 'REG-EXP-001',
            'activo' => true,
            'correo_laboral' => 'laboral@example.test',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'historial_laboral' => ['view', 'update', 'delete'],
        ]);

        $this->assertFalse($user->can('update', $history));
        $this->assertFalse($user->can('delete', $history));

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'historial-laboral')
            ->assertSee('Historial de movimientos laborales')
            ->assertDontSee('Editar información')
            ->assertDontSee('wire:click="editRecord('.$history->id.')"', false)
            ->call('editRecord', $history->id)
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('trabajadores.historial-laboral', [
                'trabajador' => $worker->id,
                'editar' => $history->id,
                'desde_expediente' => 1,
            ]))
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Trabajadores\HistorialLaboral::class, ['trabajador' => $worker])
            ->call('edit', $history->id)
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Trabajadores\HistorialLaboral::class, ['trabajador' => $worker])
            ->call('delete', $history->id)
            ->assertForbidden();

        $this->assertSame(1, HistorialTrabajador::query()->where('trabajador_id', $worker->id)->count());
        $this->assertDatabaseHas('historial_trabajadores', ['id' => $history->id]);
        $this->assertSame('2025-01-01', $history->fresh()->fecha_inicio->format('Y-m-d'));
        $this->assertSame('18000.00', $history->fresh()->salario_base);
    }

    public function test_creating_a_new_employment_movement_preserves_the_previous_record(): void
    {
        $worker = Trabajador::factory()->create();
        $department = Departamento::query()->create(['nombre' => 'Departamento nuevo']);
        $worksite = Obra::query()->create(['nombre' => 'Obra nueva']);
        $position = Puesto::query()->create(['nombre' => 'Puesto nuevo']);
        $oldGerencia = Gerencia::query()->create(['nombre' => 'Gerencia anterior']);
        $organizationalGerencia = GerenciaTrabajador::query()->create(['nombre' => 'Gerencia nueva']);
        $oldHistory = $worker->historialLaboral()->create([
            'gerencia_id' => $oldGerencia->id,
            'departamento_id' => $department->id,
            'obra_id' => $worksite->id,
            'puesto_id' => $position->id,
            'fecha_inicio' => today()->subYear()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000',
            'salario_diario' => '600',
            'registro_patronal' => 'REG-OLD',
            'activo' => true,
        ]);
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Reclutamiento');

        Livewire::actingAs($user)
            ->test(\App\Livewire\Trabajadores\HistorialLaboral::class, ['trabajador' => $worker])
            ->set('form.gerencia_trabajador_id', $organizationalGerencia->id)
            ->set('form.departamento_id', $department->id)
            ->set('form.obra_id', $worksite->id)
            ->set('form.puesto_id', $position->id)
            ->set('form.fecha_inicio', today()->toDateString())
            ->set('form.fecha_fin', '')
            ->set('form.salario_base', '20000')
            ->set('form.salario_diario', '700')
            ->set('form.registro_patronal', 'REG-NEW')
            ->set('form.activo', true)
            ->set('form.correo_laboral', 'new@example.test')
            ->call('save')
            ->assertHasNoErrors();

        $newHistory = $worker->historialLaboral()->latest('id')->firstOrFail();
        $this->assertNotSame($oldHistory->id, $newHistory->id);
        $this->assertSame(2, $worker->historialLaboral()->count());
        $this->assertNull($oldHistory->fresh()->fecha_fin);
        $this->assertSame($oldGerencia->id, $oldHistory->fresh()->gerencia_id);
        $this->assertSame($newHistory->id, $worker->historialLaboral()->latestEffective()->firstOrFail()->id);
    }

    public function test_expediente_edits_worker_sizes_through_the_existing_security_form(): void
    {
        $worker = Trabajador::factory()->create();
        $profile = $worker->datosEppTr()->create(['talla_zapatos' => '27']);
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Seguridad');

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('Editar tallas')
            ->call('editSizeProfile')
            ->assertRedirect(route('seguridad.inicio', [
                'editar_tallas' => $worker->id,
                'desde_expediente' => 1,
            ]));

        Livewire::actingAs($user)
            ->withQueryParams(['editar_tallas' => $worker->id, 'desde_expediente' => 1])
            ->test(\App\Livewire\Seguridad\Inicio::class)
            ->assertSet('sizeWorkerId', $worker->id)
            ->set('sizeForm.talla_zapatos', '28')
            ->call('saveWorkerSizes')
            ->assertHasNoErrors()
            ->assertRedirect(route('trabajadores.expediente', [
                'trabajador' => $worker->id,
                'seccion' => 'epp-asignado',
            ]));

        $this->assertSame(1, DatosEppTr::query()->where('trabajador_id', $worker->id)->count());
        $this->assertSame('28', $profile->fresh()->talla_zapatos);
    }

    public function test_expediente_updates_equipment_assignment_through_the_existing_systems_action(): void
    {
        $worker = Trabajador::factory()->create();
        $worksite = Obra::query()->create(['nombre' => 'Obra Sistemas']);
        $equipment = EquipoElectronico::query()->create([
            'obra_id' => $worksite->id,
            'act_ina' => 'activo',
            'marca' => 'CAVI',
            'modelo' => 'Modelo 1',
            'no_serie' => 'SERIE-EXP-001',
            'procesador' => 'Procesador 1',
            'color' => 'Negro',
            'hd' => '512GB',
            'ram' => '16GB',
            'os' => 'Linux',
            'fecha_alta' => '2026-11-23',
            'costos' => 15000,
            'tipo_dispositivo' => 'Computadora',
        ]);
        $assignment = EquipoAsignado::query()->create([
            'equipo_electronico_id' => $equipment->id,
            'trabajador_id' => $worker->id,
            'fecha_alta' => '2026-11-23',
            'fecha_baja' => null,
        ]);
        $user = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'Sistemas');

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'equipo-asignado')
            ->call('editRecord', $assignment->id)
            ->assertRedirect(route('sistemas.inicio', [
                'editar_asignacion' => $assignment->id,
                'trabajador' => $worker->id,
                'desde_expediente' => 1,
            ]));

        Livewire::actingAs($user)
            ->withQueryParams([
                'editar_asignacion' => $assignment->id,
                'trabajador' => $worker->id,
                'desde_expediente' => 1,
            ])
            ->test(\App\Livewire\Sistemas\Inicio::class)
            ->assertSet('section', 'dispositivos-usuario')
            ->call('releaseAssignment', $assignment->id)
            ->assertRedirect(route('trabajadores.expediente', [
                'trabajador' => $worker->id,
                'seccion' => 'equipo-asignado',
            ]));

        $this->assertSame(1, EquipoAsignado::query()->where('trabajador_id', $worker->id)->count());
        $this->assertNotNull($assignment->fresh()->fecha_baja);
    }

    public function test_photo_edit_preserves_old_file_on_failure_and_replaces_it_after_success(): void
    {
        Storage::fake('public');
        $oldPhotoPath = 'trabajadores/fotos/old-photo.png';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $worker = Trabajador::factory()->create(['foto_path' => $oldPhotoPath]);
        $status = EstadoCivil::factory()->create();
        $worker->informacionPersonal()->create(['estado_civil_id' => $status->id]);
        $worker->domicilio()->create([
            'direccion' => 'Inicial',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '31000',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view', 'update'],
            'informacion_personal' => ['update'],
            'domicilios' => ['update'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('editInformation')
            ->assertSee('Fotografía actual')
            ->assertSee('Reemplazar fotografía')
            ->assertSee(asset('storage/'.$oldPhotoPath), false)
            ->call('saveInformation')
            ->assertHasNoErrors();

        $this->assertSame($oldPhotoPath, $worker->fresh()->foto_path);
        Storage::disk('public')->assertExists($oldPhotoPath);

        DB::statement(
            "CREATE TRIGGER fail_worker_update BEFORE UPDATE ON trabajadors BEGIN SELECT RAISE(FAIL, 'worker update failed'); END"
        );

        try {
            Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
                ->call('editInformation')
                ->set('editPhoto', $this->pngUpload())
                ->call('saveInformation');
            $this->fail('The database transaction should fail.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame($oldPhotoPath, $worker->fresh()->foto_path);
            Storage::disk('public')->assertExists($oldPhotoPath);
            $this->assertSame([$oldPhotoPath], Storage::disk('public')->allFiles('trabajadores/fotos'));
        }

        DB::statement('DROP TRIGGER fail_worker_update');

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('editInformation')
            ->set('editPhoto', $this->pngUpload())
            ->call('saveInformation')
            ->assertHasNoErrors();

        $newPhotoPath = $worker->fresh()->foto_path;
        $this->assertNotSame($oldPhotoPath, $newPhotoPath);
        $this->assertStringStartsWith('trabajadores/fotos/', $newPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);
    }

    public function test_photo_replacement_keeps_shared_old_file_for_the_other_worker(): void
    {
        Storage::fake('public');
        $oldPhotoPath = 'trabajadores/fotos/shared-photo.png';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $worker = Trabajador::factory()->create(['foto_path' => $oldPhotoPath]);
        $otherWorker = Trabajador::factory()->create(['foto_path' => $oldPhotoPath]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view', 'update'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('editInformation')
            ->set('editPhoto', $this->pngUpload())
            ->call('saveInformation')
            ->assertHasNoErrors();

        $newPhotoPath = $worker->fresh()->foto_path;
        $this->assertNotSame($oldPhotoPath, $newPhotoPath);
        $this->assertSame($oldPhotoPath, $otherWorker->fresh()->foto_path);
        Storage::disk('public')->assertExists($oldPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $otherWorker])
            ->assertSee(asset('storage/'.$oldPhotoPath), false);
    }

    private function userWithRole(string $role, string $gerencia): User
    {
        $user = User::factory()->create([
            'email' => 'systems-test-'.$gerencia.'-'.$role.'@example.test',
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => $gerencia])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate(['nombre' => $role])->id,
        ]);

        return $user;
    }

    public function test_each_authorized_expediente_section_loads_its_empty_state(): void
    {
        $trabajador = Trabajador::factory()->create();
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'informacion_personal' => ['view'],
            'domicilios' => ['view'],
            'historial_laboral' => ['view'],
            'contratos' => ['view'],
            'contactos_emergencia' => ['view'],
            'dependientes_familiares' => ['view'],
            'vacaciones' => ['view'],
            'incapacidades' => ['view'],
            'escolaridades' => ['view'],
            'cursos' => ['view'],
            'sanciones' => ['view'],
            'clinicos' => ['view'],
            'psicologias' => ['view'],
            'equipos_asignados' => ['view'],
            'epp_asignados' => ['view'],
        ]);
        $component = Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $trabajador]);

        foreach ([
            'informacion-personal',
            'domicilio',
            'historial-laboral',
            'contratos',
            'contactos-emergencia',
            'dependientes-familiares',
            'vacaciones',
            'incapacidades',
            'escolaridad',
            'cursos',
            'sanciones',
            'evaluaciones-clinicas',
            'evaluaciones-psicologicas',
            'equipo-asignado',
            'epp-asignado',
        ] as $section) {
            $component->call('selectSection', $section)
                ->assertSee('No hay información registrada.');
        }
    }

    public function test_epp_size_profile_shows_all_real_sizes_and_formats_null_values(): void
    {
        $worker = Trabajador::factory()->create();
        $worker->datosEppTr()->create([
            'talla_zapatos' => '28',
            'talla_overol' => 'CH',
            'talla_camisa' => 'M',
            'talla_pantalon' => null,
            'talla_chaleco' => 'G',
            'talla_guantes' => 'M',
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'epp_asignados' => ['view'],
            'datos_epp_trs' => ['view'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('Perfil de tallas EPP')
            ->assertSee('Calzado')
            ->assertSee('28')
            ->assertSee('Overol')
            ->assertSee('CH')
            ->assertSee('Camisa')
            ->assertSee('M')
            ->assertSee('Pantalón')
            ->assertSee('Chaleco')
            ->assertSee('G')
            ->assertSee('Guantes')
            ->assertSee('—');
    }

    public function test_epp_section_shows_empty_profile_without_creating_one(): void
    {
        $worker = Trabajador::factory()->create();
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'epp_asignados' => ['view'],
            'datos_epp_trs' => ['view'],
        ]);

        $this->assertDatabaseCount('datos_epp_trs', 0);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('Perfil de tallas EPP')
            ->assertSee('No hay tallas registradas para este trabajador.');

        $this->assertDatabaseCount('datos_epp_trs', 0);
    }

    public function test_current_worker_size_and_historical_epp_delivery_remain_independent(): void
    {
        $worker = Trabajador::factory()->create();
        $profile = $worker->datosEppTr()->create([
            'talla_zapatos' => '28',
        ]);
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Botas históricas',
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
            'talla' => '27',
            'existencia' => 0,
        ]);
        $assignment = $worker->asignacionesEpp()->create([
            'equipo_epp_id' => $equipment->id,
            'inventario_epp_id' => $inventory->id,
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'epp_asignados' => ['view'],
            'datos_epp_trs' => ['view'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('Perfil de tallas EPP')
            ->assertSee('28')
            ->assertSee('Historial de EPP asignado')
            ->assertSee('Botas históricas')
            ->assertSee('27');

        $profile->update(['talla_zapatos' => '29']);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertSee('29')
            ->assertSee('Botas históricas')
            ->assertSee('27');

        $this->assertDatabaseHas('epp_asignados', [
            'id' => $assignment->id,
            'inventario_epp_id' => $inventory->id,
        ]);
        $this->assertDatabaseHas('inventario_epps', [
            'id' => $inventory->id,
            'talla' => '27',
        ]);
    }

    public function test_epp_size_profile_obeys_its_policy_and_epp_section_permission(): void
    {
        $worker = Trabajador::factory()->create();
        $worker->datosEppTr()->create(['talla_zapatos' => 'TALLA-PRIVADA']);

        $assignmentOnlyUser = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'epp_asignados' => ['view'],
        ]);
        $assignmentOnlyUser->update(['email' => 'epp-assignment-only@example.test']);
        Livewire::actingAs($assignmentOnlyUser)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertDontSee('Perfil de tallas EPP')
            ->assertDontSee('TALLA-PRIVADA');

        $userWithoutEppAccess = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'datos_epp_trs' => ['view'],
        ]);
        Livewire::actingAs($userWithoutEppAccess)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertForbidden()
            ->assertDontSee('TALLA-PRIVADA');
    }

    public function test_epp_expediente_eager_loads_profile_and_assignment_relations(): void
    {
        $worker = Trabajador::factory()->create();
        $worker->datosEppTr()->create(['talla_zapatos' => '28']);
        $equipment = EquipoSeguridad::query()->create([
            'tipo_epp' => 'Botas con relaciones',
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
            'talla' => '27',
            'existencia' => 2,
        ]);
        $worker->asignacionesEpp()->createMany([
            ['equipo_epp_id' => $equipment->id, 'inventario_epp_id' => $inventory->id],
            ['equipo_epp_id' => $equipment->id, 'inventario_epp_id' => $inventory->id],
        ]);
        $user = $this->userWithPermissions([
            'trabajadores' => ['view'],
            'epp_asignados' => ['view'],
            'datos_epp_trs' => ['view'],
        ]);

        Livewire::actingAs($user)->test(Expediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'epp-asignado')
            ->assertViewHas('sizeProfile', fn (?DatosEppTr $profile): bool => $profile?->talla_zapatos === '28')
            ->assertViewHas('records', function ($records): bool {
                return $records->count() === 2
                    && $records->every(fn (EppAsignado $assignment): bool =>
                        $assignment->relationLoaded('equipoSeguridad')
                        && $assignment->relationLoaded('inventarioEpp')
                    );
            });
    }

    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate([
                'nombre' => User::TIPO_ADMINISTRADOR,
            ])->id,
        ]);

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
            foreach ($actions as $action) {
                $user->permissions()
                    ->where('module', $module)
                    ->where('action', $action)
                    ->update(['allowed' => true]);
            }
        }

        return $user;
    }

    private function pngUpload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'worker.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
        );
    }
}
