<?php

namespace Tests\Feature;

use App\Livewire\Admin\Usuarios as AdminUsuarios;
use App\Livewire\Trabajadores\HistorialLaboral as HistorialLaboralComponent;
use App\Livewire\Trabajadores\Index;
use App\Models\Departamento;
use App\Models\Empresa;
use App\Models\EstadoCivil;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\Obra;
use App\Models\Parentesco;
use App\Models\Puesto;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Database\Seeders\EmpresaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use Throwable;

class TrabajadorRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_wizard_atomically_registers_global_worker_relations_and_photo(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();

        $component = $this->validWizard($admin, 2, '01');
        $component->assertSet('step', 8)
            ->assertSee('Foto y revisión')
            ->assertSee('Ana Lopez Garcia')
            ->call('registerWorker')
            ->assertHasNoErrors();

        $trabajador = Trabajador::query()->with([
            'informacionPersonal',
            'domicilio',
            'contactosEmergencia',
            'escolaridades',
            'dependientesFamiliares',
            'historialLaboral',
        ])->sole();

        $this->assertSame('NT-WIZ-01', $trabajador->nt);
        $this->assertSame('ABCD900101HCHRRR01', $trabajador->curp);
        $this->assertNotNull($trabajador->empresa_id);
        $this->assertSame(
            $trabajador->empresa_id,
            $trabajador->empresa->trabajadores()->whereKey($trabajador->id)->value('empresa_id'),
        );
        $this->assertSame('6141234567', $trabajador->informacionPersonal->celular);
        $this->assertSame('Calle Primera 123', $trabajador->domicilio->direccion);
        $this->assertSame(1, $trabajador->contactosEmergencia->count());
        $this->assertSame(1, $trabajador->escolaridades->count());
        $this->assertSame(2, $trabajador->dependientesFamiliares->count());
        $this->assertSame('Nóminas', $trabajador->historialLaboral->sole()->gerenciaTrabajador->nombre);
        $this->assertNull($trabajador->historialLaboral->sole()->gerencia_id);
        $this->assertNull($trabajador->historialLaboral->sole()->fecha_fin);
        $this->assertTrue($trabajador->historialLaboral->sole()->activo);
        $this->assertDatabaseCount('contratos', 0);

        $this->assertSame(0, $trabajador->vacaciones()->count());
        $this->assertSame(0, $trabajador->incapacidades()->count());
        $this->assertSame(0, $trabajador->cursos()->count());
        $this->assertSame(0, $trabajador->sanciones()->count());
        $this->assertSame(0, $trabajador->evaluacionesClinicas()->count());
        $this->assertSame(0, $trabajador->evaluacionesPsicologicas()->count());
        $this->assertSame(0, $trabajador->asignacionesEpp()->count());
        $this->assertSame(0, $trabajador->asignacionesEquipo()->count());

        Storage::disk('public')->assertExists($trabajador->foto_path);
        $this->assertSame('trabajadores/fotos', dirname($trabajador->foto_path));
        $this->assertNotSame('trabajador.jpg', basename($trabajador->foto_path));
        $component->assertRedirect(route('trabajadores.expediente', $trabajador));

        $this->actingAs($admin)
            ->get(route('trabajadores.expediente', $trabajador))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($trabajador->foto_path), false);

        Livewire::actingAs($admin)->test(AdminUsuarios::class)
            ->call('openSection', 'expedientes')
            ->assertSee('NT-WIZ-01');

        $systemsConsulta = User::factory()->create([
            'gerencia_id' => Gerencia::query()->where('nombre', 'Sistemas')->value('id'),
            'tipo_usuario_id' => TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->value('id'),
        ]);
        Livewire::actingAs($systemsConsulta)->test(Index::class)
            ->assertSee('NT-WIZ-01');
    }

    public function test_registration_stores_photo_on_the_worker_and_displays_it_in_its_expediente(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();

        $this->validWizard($admin, 0, '03')
            ->call('registerWorker')
            ->assertHasNoErrors();

        $worker = Trabajador::query()->sole();
        Storage::disk('public')->assertExists($worker->foto_path);
        $this->assertSame('trabajadores/fotos', dirname($worker->foto_path));
        $this->assertDatabaseHas('trabajadors', [
            'id' => $worker->id,
            'foto_path' => $worker->foto_path,
        ]);
        $this->assertSame(1, Trabajador::query()->count());

        $this->actingAs($admin)
            ->get(route('trabajadores.expediente', $worker))
            ->assertOk()
            ->assertSee(asset('storage/'.$worker->foto_path), false)
            ->assertSee('Cavi de Sombrerete S.A. de C.V.')
            ->assertSee('CSO020520748');
    }

    public function test_wizard_can_register_without_dependents(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();

        $component = $this->validWizard($admin, 0, '02');
        $component->call('registerWorker')->assertHasNoErrors();

        $worker = Trabajador::query()->sole();
        $this->assertSame(0, $worker->dependientesFamiliares()->count());
    }

    public function test_wizard_step_one_requires_all_identification_fields_before_advancing(): void
    {
        $this->seed();
        $admin = $this->centralAdmin();

        Livewire::actingAs($admin)->test(Index::class)
            ->call('startNewWorker')
            ->call('nextStep')
            ->assertHasErrors([
                'form.nt',
                'form.nombre',
                'form.apellido_paterno',
                'form.apellido_materno',
                'form.sexo',
                'form.fecha_nacimiento',
                'form.curp',
                'form.nss',
                'form.rfc',
                'form.lugar_nacimiento',
                'form.tipo_sangre_id',
            ])
            ->assertSet('step', 1);
    }

    public function test_marital_status_controls_spouse_fields_and_clears_only_incompatible_values(): void
    {
        $this->seed();
        $admin = $this->centralAdmin();
        $marriedId = EstadoCivil::query()->where('nombre', 'Casado')->firstOrFail()->id;
        $unionId = EstadoCivil::query()->where('nombre', 'Unión libre')->firstOrFail()->id;
        $singleId = EstadoCivil::query()->where('nombre', 'Soltero')->firstOrFail()->id;
        $divorcedId = EstadoCivil::query()->where('nombre', 'Divorciado')->firstOrFail()->id;
        $widowedId = EstadoCivil::query()->where('nombre', 'Viudo')->firstOrFail()->id;

        $component = $this->wizardAtStepTwo($admin, '61')
            ->set('form.estado_civil_id', $marriedId);
        $this->assertInputDisabled($component->html(), 'nombre_conyuge', false);
        $this->assertInputDisabled($component->html(), 'telefono', false);

        $component
            ->set('form.celular', '6140000001')
            ->set('form.correo', 'preservar@example.test')
            ->set('form.nombre_conyuge', 'Nombre temporal')
            ->set('form.telefono', '6141111111')
            ->set('form.estado_civil_id', $unionId);
        $this->assertInputDisabled($component->html(), 'nombre_conyuge', false);
        $this->assertInputDisabled($component->html(), 'telefono', false);

        foreach ([$singleId, $divorcedId, $widowedId] as $statusId) {
            $component->set('form.estado_civil_id', $statusId)
                ->assertSet('form.nombre_conyuge', '')
                ->assertSet('form.telefono', '')
                ->assertSet('form.celular', '6140000001')
                ->assertSet('form.correo', 'preservar@example.test');

            $this->assertInputDisabled($component->html(), 'nombre_conyuge', true);
            $this->assertInputDisabled($component->html(), 'telefono', true);
        }

        $component->call('nextStep')
            ->assertHasNoErrors()
            ->call('previousStep')
            ->assertSet('step', 2)
            ->assertSet('form.celular', '6140000001')
            ->assertSet('form.correo', 'preservar@example.test');
    }

    public function test_driving_license_controls_and_clears_license_type(): void
    {
        $this->seed();
        $admin = $this->centralAdmin();
        $component = $this->wizardAtStepTwo($admin, '62');

        $this->assertInputDisabled($component->html(), 'tipo_licencia', true);

        $component->set('form.licencia_conducir', true)
            ->set('form.tipo_licencia', 'B');
        $this->assertInputDisabled($component->html(), 'tipo_licencia', false);

        $component->set('form.licencia_conducir', false)
            ->assertSet('form.tipo_licencia', '');
        $this->assertInputDisabled($component->html(), 'tipo_licencia', true);
    }

    public function test_step_five_study_fields_follow_current_study_selection(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();
        $component = $this->validWizard($admin, 0, '63');

        $component->call('previousStep')
            ->call('previousStep')
            ->call('previousStep')
            ->assertSet('step', 5)
            ->assertSet('escolaridad.escolaridad', 'Licenciatura')
            ->set('escolaridad.estudia', 'si');
        $this->assertInputDisabled($component->html(), 'estudia_algo', false);
        $this->assertInputDisabled($component->html(), 'becas_escolares', false);

        $component->set('escolaridad.estudia_algo', 'Estudios actuales')
            ->set('escolaridad.becas_escolares', 'Beca actual')
            ->set('escolaridad.estudia', 'no')
            ->assertSet('escolaridad.estudia_algo', '')
            ->assertSet('escolaridad.becas_escolares', '');
        $this->assertInputDisabled($component->html(), 'estudia_algo', true);
        $this->assertInputDisabled($component->html(), 'becas_escolares', true);

        $component->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 6)
            ->assertSet('escolaridad.escolaridad', 'Licenciatura')
            ->call('previousStep')
            ->set('escolaridad.estudia', 'si');
        $this->assertInputDisabled($component->html(), 'estudia_algo', false);
        $this->assertInputDisabled($component->html(), 'becas_escolares', false);
        $component->call('nextStep')->assertHasNoErrors()->assertSet('step', 6);
    }

    public function test_final_registration_discards_values_from_disabled_fields(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();
        $component = $this->validWizard($admin, 0, '64')
            ->set('form.nombre_conyuge', 'No guardar')
            ->set('form.telefono', '6149999999')
            ->set('form.licencia_conducir', false)
            ->set('form.tipo_licencia', 'Tipo incompatible')
            ->set('escolaridad.estudia_algo', 'No guardar')
            ->set('escolaridad.becas_escolares', 'No guardar');

        $component->call('registerWorker')->assertHasNoErrors();

        $worker = Trabajador::query()->sole();
        $personalInfo = $worker->informacionPersonal()->sole();
        $education = $worker->escolaridades()->sole();

        $this->assertSame('6141234567', $personalInfo->celular);
        $this->assertSame('ana@example.test', $personalInfo->correo);
        $this->assertNull($personalInfo->nombre_conyuge);
        $this->assertNull($personalInfo->telefono);
        $this->assertFalse($personalInfo->licencia_conducir);
        $this->assertNull($personalInfo->tipo_licencia);
        $this->assertSame('no', $education->estudia);
        $this->assertNull($education->estudia_algo);
        $this->assertNull($education->becas_escolares);
    }

    public function test_history_create_and_edit_use_organizational_gerencia_without_rewriting_legacy_gerencia(): void
    {
        $this->seed();
        $admin = $this->centralAdmin();
        $worker = Trabajador::factory()->create();
        $gerenciaTrabajador = GerenciaTrabajador::query()->create([
            'nombre' => 'Gerencia organizacional prueba',
        ]);
        $departamento = Departamento::query()->create(['nombre' => 'Departamento historial']);
        $obra = Obra::query()->create(['nombre' => 'Obra historial']);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto historial']);

        Livewire::actingAs($admin)->test(HistorialLaboralComponent::class, ['trabajador' => $worker])
            ->set('form.gerencia_trabajador_id', $gerenciaTrabajador->id)
            ->set('form.departamento_id', $departamento->id)
            ->set('form.obra_id', $obra->id)
            ->set('form.puesto_id', $puesto->id)
            ->set('form.fecha_inicio', today()->toDateString())
            ->set('form.salario_base', '18000')
            ->set('form.salario_diario', '600')
            ->set('form.registro_patronal', 'REG-ORG-002')
            ->set('form.activo', true)
            ->call('save')
            ->assertHasNoErrors();

        $newHistory = $worker->historialLaboral()->sole();
        $this->assertSame($gerenciaTrabajador->id, $newHistory->gerencia_trabajador_id);
        $this->assertNull($newHistory->gerencia_id);

        $legacyGerencia = Gerencia::query()->create(['nombre' => 'Gerencia acceso histórica']);
        $legacyHistory = $worker->historialLaboral()->create([
            'departamento_id' => $departamento->id,
            'obra_id' => $obra->id,
            'puesto_id' => $puesto->id,
            'gerencia_id' => $legacyGerencia->id,
            'fecha_inicio' => today()->subYear()->toDateString(),
            'salario_base' => '16000',
            'salario_diario' => '500',
            'registro_patronal' => 'REG-LEG-002',
            'activo' => true,
        ]);

        Livewire::actingAs($admin)->test(HistorialLaboralComponent::class, ['trabajador' => $worker])
            ->call('edit', $legacyHistory->id)
            ->set('form.gerencia_trabajador_id', $gerenciaTrabajador->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($legacyGerencia->id, $legacyHistory->fresh()->gerencia_id);
        $this->assertSame($gerenciaTrabajador->id, $legacyHistory->fresh()->gerencia_trabajador_id);
    }

    public function test_wizard_rejects_an_inactive_catalog_before_creating_a_worker(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();
        $component = $this->validWizard($admin, 0, '05');
        $obraId = $component->get('historial.obra_id');

        Obra::query()->whereKey($obraId)->update(['activo' => false]);

        $component->call('registerWorker')
            ->assertHasErrors(['historial.obra_id']);

        $this->assertDatabaseCount('trabajadors', 0);
    }

    public function test_photo_validation_rejects_non_images_before_any_database_write(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();

        $component = $this->validWizard(
            $admin,
            0,
            '03',
            UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
        );
        $component->call('registerWorker')->assertHasErrors(['foto']);

        $this->assertDatabaseCount('trabajadors', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('trabajadores/fotos'));
    }

    public function test_company_seeder_is_idempotent_and_initial_registration_forces_active_history(): void
    {
        $this->seed();
        Storage::fake('public');
        $this->seed(EmpresaSeeder::class);
        $this->seed(EmpresaSeeder::class);

        $this->assertDatabaseCount('empresas', 3);
        $this->assertDatabaseHas('empresas', [
            'razon_social' => 'Cavi de Sombrerete S.A. de C.V.',
            'rfc' => 'CSO020520748',
            'dom_fiscal' => 'Calle Benemérito de las Américas No. 137, Col. López Mateos, Sombrerete, Zac.',
        ]);
        $this->assertDatabaseHas('empresas', [
            'razon_social' => 'Montajes y Estructuras de Zacatecas S.A. de C.V.',
            'rfc' => 'MEZ050520JD8',
            'dom_fiscal' => 'Calle Benemérito de las Américas No. 137, Col. López Mateos, Sombrerete, Zac.',
        ]);
        $this->assertDatabaseHas('empresas', [
            'razon_social' => 'Concretos Cavi S.A. de C.V.',
            'rfc' => 'CCA1402191X8',
            'dom_fiscal' => 'Calle Benemérito de las Américas No. 137, Col. López Mateos, Sombrerete, Zac.',
        ]);

        $component = $this->validWizard($this->centralAdmin(), 0, '71')
            ->set('historial.activo', false);

        $component->call('registerWorker')->assertHasNoErrors();

        $trabajador = Trabajador::query()->sole();
        $this->assertTrue($trabajador->historialLaboral()->sole()->activo);
        $this->assertSame('Activo', $trabajador->historialLaboral()->sole()->estado_vigencia);
    }

    public function test_registration_starts_without_a_company_and_rejects_nonexistent_companies(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();

        Livewire::actingAs($admin)->test(Index::class)
            ->call('startNewWorker')
            ->assertSet('form.empresa_id', '')
            ->assertSee('Empresa correspondiente')
            ->assertSee('Cavi de Sombrerete S.A. de C.V.')
            ->assertSee('Montajes y Estructuras de Zacatecas S.A. de C.V.')
            ->assertSee('Concretos Cavi S.A. de C.V.')
            ->assertDontSee('Situación laboral activa');

        $this->validWizard($admin, 0, '72')
            ->set('form.empresa_id', 999999)
            ->call('registerWorker')
            ->assertHasErrors(['form.empresa_id']);

        $this->assertDatabaseCount('trabajadors', 0);
    }

    public function test_database_failure_rolls_back_worker_records_and_removes_uploaded_photo(): void
    {
        $this->seed();
        Storage::fake('public');
        $admin = $this->centralAdmin();
        $component = $this->validWizard($admin, 1, '04');

        DB::statement(
            "CREATE TRIGGER fail_history_insert BEFORE INSERT ON historial_trabajadores BEGIN SELECT RAISE(FAIL, 'history insert failed'); END"
        );

        $caught = null;
        try {
            $component->call('registerWorker');
        } catch (Throwable $exception) {
            $caught = $exception;
        }

        $this->assertNotNull($caught);
        $this->assertTrue(
            $caught instanceof QueryException
            || $caught->getPrevious() instanceof QueryException,
            'The database failure must be rethrown after photo cleanup.',
        );
        $this->assertDatabaseCount('trabajadors', 0);
        $this->assertDatabaseCount('informacion_personal', 0);
        $this->assertDatabaseCount('domicilios', 0);
        $this->assertDatabaseCount('contacto_emergencias', 0);
        $this->assertDatabaseCount('escolaridades', 0);
        $this->assertDatabaseCount('dependientes_familiares', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('trabajadores/fotos'));
    }

    private function validWizard(
        User $admin,
        int $dependentCount,
        string $suffix,
        ?UploadedFile $photo = null,
    ) {
        $bloodTypeId = TipoSangre::query()->firstOrCreate(['nombre' => 'O+'])->id;
        $maritalStatusId = EstadoCivil::query()->firstOrCreate(['nombre' => 'Soltero'])->id;
        $parentescoId = Parentesco::query()->firstOrCreate(['nombre' => 'Madre'])->id;
        $gerenciaTrabajadorId = GerenciaTrabajador::query()->firstOrCreate(['nombre' => 'Nóminas'])->id;
        $departmentId = Departamento::query()->firstOrCreate(['nombre' => 'Producción'])->id;
        $obraId = Obra::query()->firstOrCreate(['nombre' => 'Obra Norte'])->id;
        $puestoId = Puesto::query()->firstOrCreate(['nombre' => 'Operador'])->id;
        $empresaId = $this->companyId();

        $component = Livewire::actingAs($admin)->test(Index::class)
            ->call('startNewWorker')
            ->set('form.nt', 'NT-WIZ-'.$suffix)
            ->set('form.nombre', 'Ana')
            ->set('form.apellido_paterno', 'Lopez')
            ->set('form.apellido_materno', 'Garcia')
            ->set('form.sexo', 'mujer')
            ->set('form.nss', '12345678901')
            ->set('form.curp', 'ABCD900101HCHRRR'.$suffix)
            ->set('form.rfc', 'ABCD900101ABC')
            ->set('form.fecha_nacimiento', '1990-01-01')
            ->set('form.lugar_nacimiento', 'Chihuahua, Chih.')
            ->set('form.tipo_sangre_id', $bloodTypeId)
            ->set('form.empresa_id', $empresaId)
            ->assertSet('form.nt', 'NT-WIZ-'.$suffix)
            ->assertSet('form.nombre', 'Ana')
            ->assertSet('step', 1);

        $component->call('nextStep')
            ->assertHasNoErrors()
            ->set('form.estado_civil_id', $maritalStatusId)
            ->set('form.celular', '6141234567')
            ->set('form.correo', 'ana@example.test')
            ->set('form.licencia_conducir', true)
            ->set('form.tipo_licencia', 'Chofer')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->set('form.direccion', 'Calle Primera 123')
            ->set('form.colonia', 'Centro')
            ->set('form.municipio', 'Chihuahua')
            ->set('form.cp', '01234')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->set('contacto.parentesco_id', $parentescoId)
            ->set('contacto.emergencia_c', 'María Lopez')
            ->set('contacto.telefono_emergencia', '6147654321')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->set('escolaridad.escolaridad', 'Licenciatura')
            ->set('escolaridad.profesion', 'Ingeniería')
            ->set('escolaridad.doc_profecion', 'Título profesional')
            ->set('escolaridad.matricula_cp', 'CED-100')
            ->set('escolaridad.estudia', 'no')
            ->set('escolaridad.grado_escolar', 'Titulado')
            ->call('nextStep')
            ->assertHasNoErrors();

        for ($index = 0; $index < $dependentCount; $index++) {
            $component->call('addDependent')
                ->set("dependientes.$index.parentesco_id", $parentescoId)
                ->set("dependientes.$index.nombre", 'Familiar '.$index)
                ->set("dependientes.$index.apellido_paterno", 'Lopez')
                ->set("dependientes.$index.sexo", 'mujer')
                ->set("dependientes.$index.curp", 'ABCD120101HCHRRR'.sprintf('%02d', $index + 1))
                ->set("dependientes.$index.es_beneficiario", $index === 0);
        }

        $component->call('nextStep')
            ->assertHasNoErrors()
            ->set('historial.departamento_id', $departmentId)
            ->set('historial.obra_id', $obraId)
            ->set('historial.puesto_id', $puestoId)
            ->set('historial.gerencia_trabajador_id', $gerenciaTrabajadorId)
            ->set('historial.fecha_inicio', today()->subMonth()->toDateString())
            ->set('historial.salario_base', '18000.00')
            ->set('historial.salario_diario', '600.00')
            ->set('historial.registro_patronal', 'REG-001')
            ->set('historial.activo', true)
            ->set('historial.correo_laboral', 'ana.laboral@example.test')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->set('foto', $photo ?? UploadedFile::fake()->createWithContent(
                'trabajador.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            ));

        return $component;
    }

    private function wizardAtStepTwo(User $admin, string $suffix)
    {
        $bloodTypeId = TipoSangre::query()->firstOrCreate(['nombre' => 'O+'])->id;

        return Livewire::actingAs($admin)->test(Index::class)
            ->call('startNewWorker')
            ->set('form.nt', 'NT-WIZ-'.$suffix)
            ->set('form.nombre', 'Ana')
            ->set('form.apellido_paterno', 'Lopez')
            ->set('form.apellido_materno', 'Garcia')
            ->set('form.sexo', 'mujer')
            ->set('form.nss', '12345678901')
            ->set('form.curp', 'ABCD900101HCHRRR'.$suffix)
            ->set('form.rfc', 'ABCD900101ABC')
            ->set('form.fecha_nacimiento', '1990-01-01')
            ->set('form.lugar_nacimiento', 'Chihuahua, Chih.')
            ->set('form.tipo_sangre_id', $bloodTypeId)
            ->set('form.empresa_id', $this->companyId())
            ->call('nextStep')
            ->assertHasNoErrors();
    }

    private function companyId(): int
    {
        return (int) Empresa::query()->firstOrCreate(
            ['rfc' => 'CSO020520748'],
            [
                'razon_social' => 'Cavi de Sombrerete S.A. de C.V.',
                'dom_fiscal' => 'Domicilio de prueba',
            ],
        )->id;
    }

    private function assertInputDisabled(string $html, string $id, bool $expected): void
    {
        $pattern = '/<input\b(?=[^>]*\bid="'.preg_quote($id, '/').'")[^>]*>/s';
        $this->assertSame(1, preg_match($pattern, $html, $matches), "Input {$id} was not rendered.");
        $disabled = preg_match('/(?:^|\s)disabled(?:\s|=|>)/', $matches[0]) === 1;

        $this->assertSame($expected, $disabled, "Input {$id} has an unexpected disabled state.");
    }

    private function centralAdmin(): User
    {
        return User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->where('nombre', User::TIPO_ADMINISTRADOR)->value('id'),
        ]);
    }
}
