<?php

namespace Tests\Feature;

use App\Models\Clinico;
use App\Models\ContactoEmergencia;
use App\Models\Contrato;
use App\Models\Curso;
use App\Models\CursoCatalogo;
use App\Models\Departamento;
use App\Models\DependienteFamiliar;
use App\Models\EppAsignado;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\EquipoSeguridad;
use App\Models\Escolaridad;
use App\Models\EstadoCivil;
use App\Models\FallaEquipoElectronico;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\InventarioEpp;
use App\Models\InformacionPersonal;
use App\Models\Obra;
use App\Models\Parentesco;
use App\Models\Psicologia;
use App\Models\Puesto;
use App\Models\Sancion;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vacacion;
use App\Support\AccessControl;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApiResourcesCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $user = User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate([
                'nombre' => User::TIPO_ADMINISTRADOR,
            ])->id,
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

        $this->actingAs($user);
    }

    public static function resources(): array
    {
        return [
            'departamentos' => ['departamentos', Departamento::class, ['nombre']],
            'estados-civiles' => ['estados-civiles', EstadoCivil::class, ['nombre']],
            'gerencias' => ['gerencias', Gerencia::class, ['nombre']],
            'obras' => ['obras', Obra::class, ['nombre']],
            'parentescos' => ['parentescos', Parentesco::class, ['nombre']],
            'puestos' => ['puestos', Puesto::class, ['nombre']],
            'tipos-usuario' => ['tipos-usuario', TipoUsuarioCh::class, ['nombre']],
            'vacaciones' => ['vacaciones', Vacacion::class, ['trabajador']],
            'contratos' => ['contratos', Contrato::class, ['trabajador']],
            'incapacidades' => ['incapacidades', Incapacidad::class, ['trabajador']],
            'psicologias' => ['psicologias', Psicologia::class, ['trabajador']],
            'clinicos' => ['clinicos', Clinico::class, ['trabajador']],
            'escolaridades' => ['escolaridades', Escolaridad::class, ['trabajador']],
            'cursos' => ['cursos', Curso::class, ['trabajador', 'catalogo']],
            'sanciones' => ['sanciones', Sancion::class, ['trabajador']],
            'historial-trabajadores' => [
                'historial-trabajadores',
                HistorialTrabajador::class,
                ['trabajador', 'departamento', 'obra', 'puesto', 'gerencia', 'gerencia_trabajador'],
            ],
            'informacion-personal' => [
                'informacion-personal',
                InformacionPersonal::class,
                ['trabajador', 'estado_civil'],
            ],
            'contactos-emergencia' => [
                'contactos-emergencia',
                ContactoEmergencia::class,
                ['trabajador', 'parentesco'],
            ],
            'dependientes-familiares' => [
                'dependientes-familiares',
                DependienteFamiliar::class,
                ['trabajador', 'parentesco'],
            ],
            'equipos-seguridad' => ['equipos-seguridad', EquipoSeguridad::class, []],
            'equipos-electronicos' => ['equipos-electronicos', EquipoElectronico::class, ['obra']],
            'equipos-asignados' => [
                'equipos-asignados',
                EquipoAsignado::class,
                ['equipo_electronico', 'trabajador'],
            ],
            'epp-asignados' => [
                'epp-asignados',
                EppAsignado::class,
                ['trabajador', 'equipo_seguridad', 'inventario_epp'],
            ],
            'fallas-equipo-electronico' => [
                'fallas-equipo-electronico',
                FallaEquipoElectronico::class,
                ['equipo_electronico'],
            ],
        ];
    }

    #[DataProvider('resources')]
    public function test_resource_exposes_a_working_authenticated_json_crud(
        string $resource,
        string $modelClass,
        array $relations
    ): void {
        $uri = "/api/{$resource}";
        $payload = $this->payloadFor($resource);
        $foreignKey = $this->foreignKeyFor($resource);

        $index = $this->getJson($uri)->assertOk();

        if ($resource === 'tipos-usuario') {
            $index->assertJsonStructure([['id', 'nombre']]);
        } elseif ($resource === 'gerencias') {
            $index->assertJsonFragment(['nombre' => 'Reclutamiento']);
        } else {
            $index->assertExactJson([]);
        }

        if ($foreignKey !== null) {
            $invalidPayload = $payload;
            $invalidPayload[$foreignKey] = 99999999;

            $this->postJson($uri, $invalidPayload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$foreignKey]);
        }

        if ($resource === 'tipos-usuario') {
            $this->postJson($uri, ['nombre' => 'Tipo API repetido'])->assertCreated();
            $this->postJson($uri, ['nombre' => 'Tipo API repetido'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['nombre']);
        }

        $created = $this->postJson($uri, $payload)->assertCreated();
        $model = $modelClass::query()->findOrFail($created->json('id'));
        $this->assertDatabaseHas($model->getTable(), ['id' => $model->id]);

        if (isset($payload['trabajador_id'])) {
            $this->getJson("{$uri}?trabajador_id={$payload['trabajador_id']}")
                ->assertOk()
                ->assertJsonFragment(['id' => $model->id]);
        }

        $expectedStructure = array_merge(['id'], $relations);

        $this->getJson($uri)
            ->assertOk()
            ->assertJsonStructure([$expectedStructure]);

        $this->getJson("{$uri}/{$model->id}")
            ->assertOk()
            ->assertJsonPath('id', $model->id)
            ->assertJsonStructure($expectedStructure);

        if ($resource === 'epp-asignados') {
            $this->patchJson("{$uri}/{$model->id}", ['equipo_epp_id' => $payload['equipo_epp_id']])
                ->assertForbidden();
            $this->deleteJson("{$uri}/{$model->id}")->assertForbidden();
            $this->assertDatabaseHas($model->getTable(), ['id' => $model->id]);

            return;
        }

        $update = $this->updateFor($resource, $payload);

        $updated = $this->patchJson("{$uri}/{$model->id}", $update)->assertOk();
        $updatedField = array_key_first($update);
        $updatedValue = $updated->json($updatedField);

        if (
            is_string($update[$updatedField])
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $update[$updatedField]) === 1
        ) {
            $this->assertStringStartsWith($update[$updatedField], $updatedValue);
        } else {
            $this->assertSame($update[$updatedField], $updatedValue);
        }

        $databaseValue = $update[$updatedField];

        if (
            is_string($databaseValue)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $databaseValue) === 1
        ) {
            $databaseValue .= ' 00:00:00';
        }

        $this->assertDatabaseHas($model->getTable(), [
            'id' => $model->id,
            $updatedField => $databaseValue,
        ]);

        $deletion = $this->deleteJson("{$uri}/{$model->id}");
        if ($resource === 'contratos') {
            $deletion->assertStatus(405);
            $this->assertDatabaseHas($model->getTable(), ['id' => $model->id]);

            return;
        }

        $deletion->assertNoContent();

        if (in_array(
            SoftDeletes::class,
            class_uses_recursive($modelClass),
            true
        )) {
            $this->assertSoftDeleted($model->getTable(), ['id' => $model->id]);
        } else {
            $this->assertDatabaseMissing($model->getTable(), ['id' => $model->id]);
        }
    }

    public function test_history_api_does_not_assign_inactive_catalogs_but_can_keep_existing_history(): void
    {
        $worker = $this->worker();
        $department = Departamento::query()->create(['nombre' => 'Departamento API activo']);
        $assignedObra = Obra::query()->create(['nombre' => 'Obra API asignada']);
        $otherInactiveObra = Obra::query()->create([
            'nombre' => 'Otra obra API inactiva',
            'activo' => false,
        ]);
        $puesto = Puesto::query()->create(['nombre' => 'Puesto API activo']);
        $gerencia = Gerencia::query()->create(['nombre' => 'Gerencia API historial']);

        $history = HistorialTrabajador::query()->create([
            'trabajador_id' => $worker->id,
            'departamento_id' => $department->id,
            'obra_id' => $assignedObra->id,
            'puesto_id' => $puesto->id,
            'gerencia_id' => $gerencia->id,
            'fecha_inicio' => today()->toDateString(),
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-API-INACTIVE',
            'activo' => true,
        ]);
        $assignedObra->update(['activo' => false]);

        $this->patchJson("/api/historial-trabajadores/{$history->id}", [
            'obra_id' => $assignedObra->id,
        ])->assertOk()
            ->assertJsonPath('obra_id', $assignedObra->id);

        $this->patchJson("/api/historial-trabajadores/{$history->id}", [
            'obra_id' => $otherInactiveObra->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['obra_id']);
    }

    private function payloadFor(string $resource): array
    {
        return match ($resource) {
            'departamentos' => ['nombre' => 'Departamento API'],
            'estados-civiles' => ['nombre' => 'Estado API'],
            'gerencias' => ['nombre' => 'Gerencia API'],
            'obras' => ['nombre' => 'Obra API'],
            'parentescos' => ['nombre' => 'Parentesco API'],
            'puestos' => ['nombre' => 'Puesto API'],
            'tipos-usuario' => ['nombre' => 'Tipo API '.Str::random(8)],
            'vacaciones' => [
                'trabajador_id' => $this->worker()->id,
                'fecha_inicio' => today()->addDays(30)->toDateString(),
                'fecha_fin' => today()->addDays(34)->toDateString(),
                'dias' => 5,
                'tipo' => 'Anual',
                'folio' => 'FOLIO-MANIPULADO',
            ],
            'contratos' => [
                'trabajador_id' => $this->worker()->id,
                'tipo' => 'Obra determinada',
                'fecha_registro' => '2026-01-01',
            ],
            'incapacidades' => [
                'trabajador_id' => $this->worker()->id,
                'tipo' => 'Enfermedad general',
                'fecha_inicio' => '2026-01-01',
                'fecha_termino' => '2026-01-03',
            ],
            'psicologias' => [
                'trabajador_id' => $this->worker()->id,
                'inteligencia' => 'Promedio',
                'niveles_da' => 'Medio',
                'personalidad' => 'Estable',
                'competencias' => 'Trabajo en equipo',
                'niveles_dan' => 'no',
                'comportamiento' => 'Adecuado',
                'fecha_eval' => '2026-01-01',
            ],
            'clinicos' => [
                'trabajador_id' => $this->worker()->id,
                'tipo_examen' => 'Ingreso',
                'fecha_evaluacion' => '2026-01-01',
                'peso' => 70.25,
                'talla' => 1.75,
                'imc' => 22.94,
                'tas' => '120',
                'tad' => '80',
                'glucosa' => 90.00,
                'colesterol' => 180.00,
                'trigliceridos' => 120.00,
                'urea' => 25.00,
                'hemoglobina' => 15.00,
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
            ],
            'escolaridades' => [
                'trabajador_id' => $this->worker()->id,
                'escolaridad' => 'Licenciatura',
                'profesion' => 'Ingeniería',
                'doc_profecion' => 'Título',
                'matricula_cp' => 'MAT12345',
                'estudia' => 'no',
                'estudia_algo' => null,
                'becas_escolares' => null,
                'grado_escolar' => 'Titulado',
            ],
            'cursos' => [
                'trabajador_id' => $this->worker()->id,
                'curso_catalogo_id' => CursoCatalogo::query()->create([
                    'seccion' => CursoCatalogo::SECCION_CAPACITACION,
                    'tipo' => 'Inicial',
                    'instructor' => 'Instructor de prueba',
                    'tema' => 'Seguridad industrial',
                ])->id,
            ],
            'sanciones' => [
                'trabajador_id' => $this->worker()->id,
                'fecha' => '2026-01-01',
                'tipo' => 'Acta administrativa',
                'motivo' => 'Motivo de prueba',
                'adjunto' => null,
            ],
            'historial-trabajadores' => [
                'trabajador_id' => $this->worker()->id,
                'departamento_id' => Departamento::query()->create(['nombre' => 'Departamento API'])->id,
                'obra_id' => Obra::query()->create(['nombre' => 'Obra API'])->id,
                'puesto_id' => Puesto::query()->create(['nombre' => 'Puesto API'])->id,
                'gerencia_trabajador_id' => GerenciaTrabajador::query()->create(['nombre' => 'Gerencia API'])->id,
                'fecha_inicio' => '2026-01-01',
                'fecha_fin' => null,
                'salario_base' => '18000.00',
                'salario_diario' => '600.00',
                'registro_patronal' => 'REG-API-001',
                'activo' => true,
                'correo_laboral' => null,
            ],
            'informacion-personal' => [
                'trabajador_id' => $this->worker()->id,
                'estado_civil_id' => EstadoCivil::query()->create(['nombre' => 'Estado API'])->id,
                'nombre_conyuge' => null,
                'celular' => null,
                'telefono' => null,
                'correo' => null,
                'licencia_conducir' => false,
                'tipo_licencia' => null,
            ],
            'contactos-emergencia' => [
                'trabajador_id' => $this->worker()->id,
                'parentesco_id' => Parentesco::query()->create(['nombre' => 'Parentesco API'])->id,
                'emergencia_c' => 'Contacto API',
                'telefono_emergencia' => '6141234567',
            ],
            'dependientes-familiares' => [
                'trabajador_id' => $this->worker()->id,
                'parentesco_id' => Parentesco::query()->create(['nombre' => 'Parentesco API'])->id,
                'nombre' => 'Dependiente',
                'apellido_paterno' => 'Lopez',
                'apellido_materno' => null,
                'sexo' => 'mujer',
                'curp' => 'ABCD900101HCHRRR01',
                'es_beneficiario' => false,
            ],
            'equipos-seguridad' => $this->safetyEquipmentData(),
            'equipos-electronicos' => [
                'obra_id' => Obra::query()->create(['nombre' => 'Obra equipo API'])->id,
                'act_ina' => 'ACTIVO',
                'marca' => 'Marca',
                'modelo' => 'Modelo',
                'no_serie' => 'SERIE-API-01',
                'procesador' => 'Procesador',
                'color' => 'Negro',
                'hd' => '512GB',
                'ram' => '16GB',
                'os' => 'Linux',
                'fecha_alta' => '2026-01-01',
                'foto' => null,
                'costos' => 15000,
                'tipo_dispositivo' => 'Computadora',
            ],
            'equipos-asignados' => [
                'equipo_electronico_id' => EquipoElectronico::query()->create(
                    $this->payloadFor('equipos-electronicos')
                )->id,
                'trabajador_id' => $this->worker()->id,
                'fecha_alta' => '2026-01-01',
                'fecha_baja' => null,
            ],
            'epp-asignados' => [
                ...$this->eppAssignmentData(),
            ],
            'fallas-equipo-electronico' => [
                'equipo_electronico_id' => EquipoElectronico::query()->create(
                    $this->payloadFor('equipos-electronicos')
                )->id,
                'falla' => 'Pantalla',
                'descripcion' => 'Descripción de prueba',
                'fecha' => '2026-01-01',
            ],
            default => throw new \InvalidArgumentException("No existe payload de prueba para {$resource}."),
        };
    }

    private function updateFor(string $resource, array $payload): array
    {
        return match ($resource) {
            'departamentos', 'estados-civiles', 'gerencias', 'obras', 'parentescos', 'puestos',
            'tipos-usuario' => ['nombre' => 'Actualizado API'],
            'vacaciones' => ['tipo' => 'Tipo actualizado'],
            'contratos' => ['tipo' => 'BASE'],
            'incapacidades' => ['tipo' => 'Tipo actualizado'],
            'psicologias' => ['inteligencia' => 'Actualizada'],
            'clinicos' => ['tipo_examen' => 'Seguimiento'],
            'escolaridades' => ['escolaridad' => 'Posgrado'],
            'cursos' => [
                'curso_catalogo_id' => CursoCatalogo::query()->create([
                    'seccion' => CursoCatalogo::SECCION_INSTRUCTORES,
                    'tipo' => null,
                    'instructor' => 'Instructor actualizado',
                    'tema' => 'Tema actualizado',
                ])->id,
            ],
            'sanciones' => ['motivo' => 'Motivo actualizado'],
            'historial-trabajadores' => ['registro_patronal' => 'REG-API-002'],
            'informacion-personal' => ['licencia_conducir' => true],
            'contactos-emergencia' => ['emergencia_c' => 'Contacto actualizado'],
            'dependientes-familiares' => ['nombre' => 'Nombre actualizado'],
            'equipos-seguridad' => ['tipo_epp' => 'Casco actualizado'],
            'equipos-electronicos' => ['marca' => 'Marca actualizada'],
            'equipos-asignados' => ['fecha_alta' => '2026-02-01'],
            'epp-asignados' => [
                'equipo_epp_id' => EquipoSeguridad::query()->create($this->safetyEquipmentData())->id,
            ],
            'fallas-equipo-electronico' => ['falla' => 'Falla actualizada'],
            default => throw new \InvalidArgumentException("No existe update de prueba para {$resource}."),
        };
    }

    private function foreignKeyFor(string $resource): ?string
    {
        return match ($resource) {
            'vacaciones', 'contratos', 'incapacidades', 'psicologias', 'clinicos',
            'escolaridades', 'cursos', 'sanciones' => 'trabajador_id',
            'historial-trabajadores' => 'departamento_id',
            'informacion-personal' => 'estado_civil_id',
            'contactos-emergencia', 'dependientes-familiares' => 'parentesco_id',
            'equipos-electronicos' => 'obra_id',
            'equipos-asignados', 'fallas-equipo-electronico' => 'equipo_electronico_id',
            'epp-asignados' => 'equipo_epp_id',
            default => null,
        };
    }

    private function worker(): Trabajador
    {
        return Trabajador::factory()->create();
    }

    private function safetyEquipmentData(): array
    {
        return [
            'tipo_epp' => 'Casco',
            'talla_zapatos' => '27',
            'talla_overol' => 'M',
            'talla_camisa' => 'M',
            'talla_pantalon' => '32',
            'talla_chaleco' => 'M',
            'fecha' => '2026-01-01',
            'talla_requerida' => 'ninguna',
        ];
    }

    private function eppAssignmentData(): array
    {
        $worker = $this->worker();
        $worker->historialLaboral()->create([
            'departamento_id' => Departamento::query()->create(['nombre' => 'Departamento EPP API'])->id,
            'obra_id' => Obra::query()->create(['nombre' => 'Obra EPP API'])->id,
            'puesto_id' => Puesto::query()->create(['nombre' => 'Puesto EPP API'])->id,
            'gerencia_id' => Gerencia::query()->create(['nombre' => 'Gerencia EPP API'])->id,
            'fecha_inicio' => today()->subDay()->toDateString(),
            'fecha_fin' => today()->addMonth()->toDateString(),
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-EPP-API',
            'activo' => true,
        ]);
        $equipment = EquipoSeguridad::query()->create(array_merge(
            $this->safetyEquipmentData(),
            ['talla_requerida' => 'zapatos'],
        ));
        $inventory = InventarioEpp::query()->create([
            'equipo_seguridad_id' => $equipment->id,
            'talla' => '27',
            'existencia' => 1,
        ]);

        return [
            'trabajador_id' => $worker->id,
            'equipo_epp_id' => $equipment->id,
            'inventario_epp_id' => $inventory->id,
        ];
    }
}
