<?php

namespace Tests\Feature;

use App\Livewire\ConsultaGlobal\Expediente as ConsultaGlobalExpediente;
use App\Livewire\Psicologia\Inicio as PsicologiaInicio;
use App\Livewire\Trabajadores\Expediente as TrabajadorExpediente;
use App\Models\Curso;
use App\Models\CursoCatalogo;
use App\Models\Gerencia;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PsicologiaCursosTest extends TestCase
{
    use RefreshDatabase;

    public function test_psychology_admin_can_manage_catalog_with_conditional_type(): void
    {
        $user = $this->userInGerencia('Psicología', User::TIPO_ADMINISTRADOR);
        $this->assertSame([
            'Instructores Internos Certificados',
            'Capacitación y Adiestramiento',
        ], CursoCatalogo::SECCIONES);
        $this->assertSame([
            'Inicial',
            'Competencia Laboral',
            'Materia de Seguridad y Medioambiente',
            'Materia de Salud',
            'Habilidades Complementarias',
            'Psicología Laboral',
        ], CursoCatalogo::TIPOS);

        $component = Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'catalogo-cursos')
            ->call('createCatalogoCurso')
            ->assertSee('Cursos y capacitaciones')
            ->assertSee(CursoCatalogo::SECCION_INSTRUCTORES)
            ->assertSee(CursoCatalogo::SECCION_CAPACITACION)
            ->assertDontSee('Selecciona un trabajador')
            ->assertDontSee('Fecha de realización')
            ->assertDontSee('wire:model="cursoConstancia"', false)
            ->assertDontSee('wire:model="cursoTrabajadorId"', false)
            ->assertDontSee('wire:model="cursoFecha', false)
            ->set('catalogoCursoSeccion', CursoCatalogo::SECCION_CAPACITACION)
            ->assertSee('Tipo')
            ->assertSee('Psicología Laboral')
            ->set('catalogoCursoTipo', 'Inicial')
            ->set('catalogoCursoSeccion', CursoCatalogo::SECCION_INSTRUCTORES)
            ->assertSet('catalogoCursoTipo', '')
            ->assertDontSee('Competencia Laboral')
            ->set('catalogoCursoTipo', 'Inicial')
            ->set('catalogoCursoInstructor', 'Instructora certificada')
            ->set('catalogoCursoTema', 'Inducción de seguridad')
            ->call('saveCatalogoCurso')
            ->assertHasErrors(['catalogoCursoTipo']);

        $this->assertSame(0, CursoCatalogo::query()->count());

        $component->set('catalogoCursoTipo', '')
            ->call('saveCatalogoCurso')
            ->assertHasNoErrors();

        $instructorCatalog = CursoCatalogo::query()->sole();
        $this->assertSame(CursoCatalogo::SECCION_INSTRUCTORES, $instructorCatalog->seccion);
        $this->assertNull($instructorCatalog->tipo);
        $this->assertSame('Instructora certificada', $instructorCatalog->instructor);
        $this->assertSame('Inducción de seguridad', $instructorCatalog->tema);

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'catalogo-cursos')
            ->call('createCatalogoCurso')
            ->set('catalogoCursoSeccion', CursoCatalogo::SECCION_CAPACITACION)
            ->set('catalogoCursoTipo', 'Competencia Laboral')
            ->set('catalogoCursoInstructor', 'Instructor laboral')
            ->set('catalogoCursoTema', 'Competencias de liderazgo')
            ->call('saveCatalogoCurso')
            ->assertHasNoErrors();

        $trainingCatalog = CursoCatalogo::query()->where('tema', 'Competencias de liderazgo')->sole();
        $this->assertSame('Competencia Laboral', $trainingCatalog->tipo);
    }

    public function test_psychology_can_assign_catalog_course_and_attach_constancia(): void
    {
        Storage::fake('public');
        $user = $this->userInGerencia('Psicología', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create(['nt' => 'PSI-CURSO-001']);
        $catalog = CursoCatalogo::query()->create([
            'seccion' => CursoCatalogo::SECCION_CAPACITACION,
            'tipo' => 'Inicial',
            'instructor' => 'Instructor de catálogo',
            'tema' => 'Inducción de seguridad',
        ]);
        $instructorCatalog = CursoCatalogo::query()->create([
            'seccion' => CursoCatalogo::SECCION_INSTRUCTORES,
            'tipo' => null,
            'instructor' => 'Instructora certificada',
            'tema' => 'Formación de instructores',
        ]);
        $legacy = $worker->cursos()->create([
            'tema' => 'Curso histórico',
            'tipo' => 'Tipo histórico',
            'instructor' => 'Instructor histórico',
            'fecha' => '2025-01-01',
        ]);

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'cursos-realizados')
            ->call('createCurso')
            ->assertSee('Curso del catálogo')
            ->assertDontSee('wire:model="cursoTema"', false)
            ->assertDontSee('Fecha de realización')
            ->set('cursoTrabajadorId', $worker->id)
            ->set('cursoCatalogoId', $catalog->id)
            ->set('cursoConstancia', UploadedFile::fake()->create('constancia.pdf', 120, 'application/pdf'))
            ->call('saveCurso')
            ->assertHasNoErrors()
            ->assertSee('Inducción de seguridad')
            ->assertSee('Ver constancia');

        $completed = $worker->cursos()->whereNotNull('curso_catalogo_id')->sole();
        $this->assertSame($catalog->id, $completed->curso_catalogo_id);
        $this->assertSame($catalog->seccion, $completed->seccion);
        $this->assertSame($catalog->tipo, $completed->tipo);
        $this->assertSame($catalog->tema, $completed->tema);
        $this->assertSame($catalog->instructor, $completed->instructor);
        $this->assertNull($completed->fecha);
        Storage::disk('public')->assertExists($completed->constancia_path);
        $this->assertDatabaseHas('cursos', ['id' => $legacy->id, 'tema' => 'Curso histórico']);

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'cursos-realizados')
            ->call('createCurso')
            ->set('cursoTrabajadorId', $worker->id)
            ->set('cursoCatalogoId', $instructorCatalog->id)
            ->call('saveCurso')
            ->assertHasNoErrors();
        $internalCompleted = $worker->cursos()->where('curso_catalogo_id', $instructorCatalog->id)->sole();
        $this->assertNull($internalCompleted->tipo);

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'cursos-realizados')
            ->call('createCurso')
            ->set('cursoTrabajadorId', $worker->id)
            ->set('cursoCatalogoId', $catalog->id)
            ->set('cursoConstancia', UploadedFile::fake()->create('archivo.exe', 100, 'application/octet-stream'))
            ->call('saveCurso')
            ->assertHasErrors(['cursoConstancia']);

        Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'cursos-realizados')
            ->call('createCurso')
            ->set('cursoTrabajadorId', $worker->id)
            ->set('cursoCatalogoId', $catalog->id)
            ->set('cursoConstancia', UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf'))
            ->call('saveCurso')
            ->assertHasErrors(['cursoConstancia']);

        $this->assertSame(3, $worker->cursos()->count());
    }

    public function test_global_expediente_lists_only_completed_courses_and_is_read_only(): void
    {
        Storage::fake('public');
        $user = $this->userInGerencia(Gerencia::CONSULTA_GLOBAL, User::TIPO_CONSULTA);
        $worker = Trabajador::factory()->create(['nt' => 'GLOBAL-CURSO-001']);
        $catalog = CursoCatalogo::query()->create([
            'seccion' => CursoCatalogo::SECCION_CAPACITACION,
            'tipo' => 'Materia de Salud',
            'instructor' => 'Instructor de prueba',
            'tema' => 'Primeros auxilios',
        ]);
        CursoCatalogo::query()->create([
            'seccion' => CursoCatalogo::SECCION_INSTRUCTORES,
            'tipo' => null,
            'instructor' => 'Instructor no asignado',
            'tema' => 'Solo disponible en catálogo',
        ]);
        $path = 'cursos/constancias/global.pdf';
        Storage::disk('public')->put($path, 'constancia de prueba');
        $course = $worker->cursos()->create([
            'curso_catalogo_id' => $catalog->id,
            'seccion' => $catalog->seccion,
            'tema' => $catalog->tema,
            'tipo' => $catalog->tipo,
            'instructor' => $catalog->instructor,
            'constancia_path' => $path,
        ]);

        $this->assertTrue($user->can('viewAny', Curso::class));
        $this->assertTrue($user->can('view', $course));
        $this->assertFalse($user->can('create', Curso::class));
        $this->assertFalse($user->can('update', $course));
        $this->assertFalse($user->can('delete', $course));
        $this->assertTrue($user->can('viewAny', CursoCatalogo::class));
        $this->assertFalse($user->can('create', CursoCatalogo::class));

        Livewire::actingAs($user)->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'cursos')
            ->assertSee('Capacitación y Adiestramiento')
            ->assertSee('Materia de Salud')
            ->assertSee('Primeros auxilios')
            ->assertSee('Instructor de prueba')
            ->assertDontSee('Solo disponible en catálogo')
            ->assertSee(route('cursos.constancia', $course), false);
        Livewire::actingAs($user)->test(TrabajadorExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'cursos')
            ->assertSee('Primeros auxilios')
            ->assertDontSee('Solo disponible en catálogo')
            ->assertSee(route('cursos.constancia', $course), false);

        $this->actingAs($user)->get(route('cursos.constancia', $course))
            ->assertOk()
            ->assertStreamedContent('constancia de prueba');
        $this->actingAs($user)->patchJson("/api/cursos/{$course->id}", [
            'curso_catalogo_id' => $catalog->id,
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/cursos/{$course->id}")->assertForbidden();

        $this->assertSame('Primeros auxilios', $course->fresh()->tema);
    }

    public function test_consultation_and_unrelated_gerencia_cannot_write_course_records(): void
    {
        $consultaPsychology = $this->userInGerencia('Psicología', User::TIPO_CONSULTA);
        $withoutAccess = $this->userInGerencia('Sistemas', User::TIPO_ADMINISTRADOR);
        $course = new Curso();
        $catalog = new CursoCatalogo();

        $this->assertTrue($consultaPsychology->can('viewAny', Curso::class));
        $this->assertFalse($consultaPsychology->can('create', Curso::class));
        $this->assertFalse($consultaPsychology->can('update', $course));
        $this->assertTrue($consultaPsychology->can('viewAny', CursoCatalogo::class));
        $this->assertFalse($consultaPsychology->can('create', CursoCatalogo::class));
        Livewire::actingAs($consultaPsychology)->test(PsicologiaInicio::class)
            ->call('openSection', 'catalogo-cursos')
            ->assertDontSee('Registrar curso')
            ->call('createCatalogoCurso')
            ->assertForbidden();
        Livewire::actingAs($consultaPsychology)->test(PsicologiaInicio::class)
            ->call('openSection', 'cursos-realizados')
            ->assertDontSee('Registrar curso realizado')
            ->call('createCurso')
            ->assertForbidden();

        $this->assertFalse($withoutAccess->can('viewAny', Curso::class));
        $this->assertFalse($withoutAccess->can('create', Curso::class));
        $this->assertFalse($withoutAccess->can('update', $course));
        $this->assertFalse($withoutAccess->can('viewAny', CursoCatalogo::class));
        $this->assertFalse($withoutAccess->can('update', $catalog));
    }

    private function userInGerencia(string $gerenciaName, string $roleName): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);
        $role = TipoUsuarioCh::query()->firstOrCreate(['nombre' => $roleName]);

        return User::factory()->create([
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }
}
