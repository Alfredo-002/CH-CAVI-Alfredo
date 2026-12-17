<?php

namespace Tests\Feature;

use App\Models\Domicilio;
use App\Models\Empresa;
use App\Models\Gerencia;
use App\Models\LugarNacimiento;
use App\Models\Parentesco;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiCrudSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('sqlite', config('database.connections.sqlite.driver'));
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

    public function test_catalog_crud_endpoints_return_and_persist_json(): void
    {
        $this->assertCatalogCrud(
            '/api/tipos-sangre',
            TipoSangre::class,
            ['nombre' => 'RH+'],
            ['nombre' => 'Rh positivo'],
        );

        $this->assertCatalogCrud(
            '/api/lugares-nacimiento',
            LugarNacimiento::class,
            ['nombre' => 'Ciudad de prueba'],
            ['nombre' => 'Ciudad actualizada'],
        );
    }

    public function test_worker_crud_uses_free_text_birthplace_and_blood_type_relationship(): void
    {
        $tipoSangre = TipoSangre::query()->create(['nombre' => 'O+']);
        $payload = $this->workerPayload($tipoSangre);

        $this->getJson('/api/trabajadores')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0);

        $created = $this->postJson('/api/trabajadores', $payload)
            ->assertCreated()
            ->assertJsonPath('lugar_nacimiento', 'Sombrerete, Zac.')
            ->assertJsonPath('tipo_sangre.id', $tipoSangre->id)
            ->assertJsonPath('empresa.id', $payload['empresa_id'])
            ->assertJsonPath('empresa.rfc', 'CSO020520748');

        $trabajador = Trabajador::query()->findOrFail($created->json('id'));
        $this->getJson('/api/trabajadores')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'lugar_nacimiento', 'tipo_sangre']],
                'current_page',
                'last_page',
                'per_page',
                'total',
                'links' => [['url', 'label', 'active']],
            ]);
        $this->assertDatabaseHas('trabajadors', [
            'id' => $trabajador->id,
            'nt' => $payload['nt'],
            'curp' => $payload['curp'],
        ]);

        $this->getJson("/api/trabajadores/{$trabajador->id}")
            ->assertOk()
            ->assertJsonPath('id', $trabajador->id)
            ->assertJsonPath('lugar_nacimiento', 'Sombrerete, Zac.')
            ->assertJsonPath('tipo_sangre.id', $tipoSangre->id);

        $updated = $payload;
        $updated['nombre'] = 'Nombre actualizado';

        $this->patchJson("/api/trabajadores/{$trabajador->id}", $updated)
            ->assertOk()
            ->assertJsonPath('nombre', 'Nombre actualizado');

        $this->assertDatabaseHas('trabajadors', [
            'id' => $trabajador->id,
            'nombre' => 'Nombre actualizado',
        ]);

        $this->deleteJson("/api/trabajadores/{$trabajador->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('trabajadors', ['id' => $trabajador->id]);
    }

    public function test_worker_store_request_rejects_missing_invalid_duplicate_and_nonexistent_values(): void
    {
        $this->postJson('/api/trabajadores', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nt',
                'nombre',
                'apellido_paterno',
                'sexo',
                'curp',
                'fecha_nacimiento',
                'lugar_nacimiento',
                'tipo_sangre_id',
                'empresa_id',
            ]);

        $tipoSangre = TipoSangre::query()->create(['nombre' => 'O+']);
        $payload = $this->workerPayload($tipoSangre);
        $payload['apellido_materno'] = null;
        $payload['nss'] = null;
        $payload['rfc'] = null;
        $payload['sexo'] = 'otro';
        $payload['fecha_nacimiento'] = 'no-es-fecha';
        $payload['lugar_nacimiento'] = str_repeat('N', 151);
        $payload['tipo_sangre_id'] = 999999;

        $this->postJson('/api/trabajadores', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'sexo',
                'fecha_nacimiento',
                'lugar_nacimiento',
                'tipo_sangre_id',
            ]);

        $payload = $this->workerPayload($tipoSangre);
        $this->postJson('/api/trabajadores', $payload)->assertCreated();

        $duplicate = $payload;
        $duplicate['nt'] = 'EMP-UNICO-02';

        $this->postJson('/api/trabajadores', $duplicate)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['curp']);

        $duplicate = $payload;
        $duplicate['curp'] = 'ZXCVBNMASDFGHJKLQW';

        $this->postJson('/api/trabajadores', $duplicate)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nt']);
    }

    public function test_worker_update_allows_existing_unique_values_but_rejects_another_workers_values(): void
    {
        $tipoSangre = TipoSangre::query()->create(['nombre' => 'O+']);
        $trabajador = Trabajador::query()->create($this->workerPayload($tipoSangre));

        $this->patchJson("/api/trabajadores/{$trabajador->id}", [
            'nt' => $trabajador->nt,
            'curp' => $trabajador->curp,
            'nombre' => 'Actualizado',
        ])
            ->assertOk()
            ->assertJsonPath('nombre', 'Actualizado');

        $otro = Trabajador::factory()->create();

        $this->patchJson("/api/trabajadores/{$trabajador->id}", [
            'nt' => $otro->nt,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nt']);

        $this->patchJson("/api/trabajadores/{$trabajador->id}", [
            'curp' => $otro->curp,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['curp']);
    }

    public function test_worker_nullable_fields_accept_null_and_string_limits_are_enforced(): void
    {
        $tipoSangre = TipoSangre::query()->create(['nombre' => 'O+']);
        $payload = $this->workerPayload($tipoSangre);
        $payload['apellido_materno'] = null;
        $payload['nss'] = null;
        $payload['rfc'] = null;

        $this->postJson('/api/trabajadores', $payload)
            ->assertCreated()
            ->assertJsonPath('apellido_materno', null)
            ->assertJsonPath('nss', null)
            ->assertJsonPath('rfc', null);

        $payload['nt'] = 'EMP-UNICO-02';
        $payload['curp'] = 'ZXCVBNMASDFGHJKLQW';
        $payload['nombre'] = str_repeat('N', 101);

        $this->postJson('/api/trabajadores', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre']);

        $payload['nombre'] = 'Nombre';
        $payload['nt'] = str_repeat('N', 16);

        $this->postJson('/api/trabajadores', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nt']);

        $payload['nt'] = 'EMP-UNICO-03';
        $payload['curp'] = 'TOO-SHORT';

        $this->postJson('/api/trabajadores', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['curp']);
    }

    public function test_enums_and_date_fields_are_validated_by_dependent_resource_requests(): void
    {
        $trabajador = Trabajador::factory()->create();
        $parentesco = Parentesco::query()->create(['nombre' => 'Prueba']);

        $this->postJson('/api/dependientes-familiares', [
            'trabajador_id' => $trabajador->id,
            'parentesco_id' => $parentesco->id,
            'nombre' => 'Dependiente',
            'apellido_paterno' => 'Prueba',
            'apellido_materno' => null,
            'sexo' => 'no-es-enum',
            'curp' => 'ABCD900101HCHRRR01',
            'es_beneficiario' => false,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sexo']);

        $this->postJson('/api/psicologias', [
            'trabajador_id' => $trabajador->id,
            'inteligencia' => 'Promedio',
            'niveles_da' => 'Medio',
            'personalidad' => 'Estable',
            'competencias' => 'Equipo',
            'niveles_dan' => 'invalido',
            'comportamiento' => 'Adecuado',
            'fecha_eval' => 'no-es-fecha',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['niveles_dan', 'fecha_eval']);

        $this->postJson('/api/vacaciones', [
            'trabajador_id' => $trabajador->id,
            'fecha_inicio' => 'fecha-mala',
            'fecha_fin' => '2026-01-05',
            'dias' => 5,
            'tipo' => 'Anual',
            'folio' => 'VAC-INVALIDA',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_inicio']);
    }

    public function test_domicilio_crud_uses_worker_binding_relationship_and_soft_deletes(): void
    {
        $trabajador = Trabajador::factory()->create();
        $payload = [
            'trabajador_id' => $trabajador->id,
            'direccion' => 'Calle Uno 123',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '01234',
        ];

        $this->getJson('/api/domicilios')
            ->assertOk()
            ->assertExactJson([]);

        $created = $this->postJson('/api/domicilios', $payload)
            ->assertCreated()
            ->assertJsonPath('trabajador.id', $trabajador->id);

        $domicilio = Domicilio::query()->findOrFail($created->json('id'));
        $this->getJson('/api/domicilios')
            ->assertOk()
            ->assertJsonStructure([['id', 'trabajador']]);
        $this->assertDatabaseHas('domicilios', [
            'id' => $domicilio->id,
            'trabajador_id' => $trabajador->id,
        ]);

        $this->getJson("/api/domicilios/{$domicilio->id}")
            ->assertOk()
            ->assertJsonPath('trabajador.id', $trabajador->id);

        $this->patchJson("/api/domicilios/{$domicilio->id}", [
            'direccion' => 'Calle Dos 456',
        ])
            ->assertOk()
            ->assertJsonPath('direccion', 'Calle Dos 456');

        $this->assertDatabaseHas('domicilios', [
            'id' => $domicilio->id,
            'direccion' => 'Calle Dos 456',
        ]);

        $this->deleteJson("/api/domicilios/{$domicilio->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('domicilios', ['id' => $domicilio->id]);
    }

    public function test_domicilio_store_request_checks_foreign_key_and_one_to_one_uniqueness(): void
    {
        $trabajador = Trabajador::factory()->create();
        $payload = [
            'trabajador_id' => $trabajador->id,
            'direccion' => 'Calle Uno 123',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '01234',
        ];

        $this->postJson('/api/domicilios', array_merge($payload, ['trabajador_id' => 999999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['trabajador_id']);

        $this->postJson('/api/domicilios', $payload)->assertCreated();

        $this->postJson('/api/domicilios', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['trabajador_id']);

        $this->postJson('/api/domicilios', array_merge($payload, ['cp' => '123456']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cp']);

        $this->patchJson('/api/domicilios/'.Domicilio::query()->value('id'), [
            'trabajador_id' => $trabajador->id,
        ])->assertOk();
    }

    public function test_api_endpoints_require_authentication(): void
    {
        auth()->logout();

        $this->getJson('/api/tipos-sangre')->assertUnauthorized();
        $this->getJson('/api/lugares-nacimiento')->assertUnauthorized();
        $this->getJson('/api/trabajadores')->assertUnauthorized();
        $this->getJson('/api/domicilios')->assertUnauthorized();
    }

    private function assertCatalogCrud(
        string $uri,
        string $modelClass,
        array $storePayload,
        array $updatePayload
    ): void {
        $this->getJson($uri)
            ->assertOk()
            ->assertExactJson([]);

        $created = $this->postJson($uri, $storePayload)
            ->assertCreated()
            ->assertJsonPath('nombre', $storePayload['nombre']);

        $model = $modelClass::query()->findOrFail($created->json('id'));
        $this->getJson($uri)
            ->assertOk()
            ->assertJsonStructure([['id', 'nombre']]);
        $this->assertDatabaseHas($model->getTable(), [
            'id' => $model->id,
            'nombre' => $storePayload['nombre'],
        ]);

        $this->getJson("{$uri}/{$model->id}")
            ->assertOk()
            ->assertJsonPath('id', $model->id);

        $this->patchJson("{$uri}/{$model->id}", $updatePayload)
            ->assertOk()
            ->assertJsonPath('nombre', $updatePayload['nombre']);

        $this->assertDatabaseHas($model->getTable(), [
            'id' => $model->id,
            'nombre' => $updatePayload['nombre'],
        ]);

        $this->deleteJson("{$uri}/{$model->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing($model->getTable(), ['id' => $model->id]);
    }

    private function workerPayload(TipoSangre $tipoSangre): array
    {
        return [
            'nt' => 'EMP-UNICO-01',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Lopez',
            'apellido_materno' => 'Garcia',
            'sexo' => 'mujer',
            'nss' => '12345678901',
            'curp' => 'ABCD900101HCHRRR01',
            'rfc' => 'ABCD900101ABC',
            'fecha_nacimiento' => '1990-01-01',
            'lugar_nacimiento' => 'Sombrerete, Zac.',
            'tipo_sangre_id' => $tipoSangre->id,
            'empresa_id' => Empresa::query()->firstOrCreate(
                ['rfc' => 'CSO020520748'],
                [
                    'razon_social' => 'Cavi de Sombrerete S.A. de C.V.',
                    'dom_fiscal' => 'Domicilio de prueba',
                ],
            )->id,
        ];
    }
}
