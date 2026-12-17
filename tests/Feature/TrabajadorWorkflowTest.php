<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Gerencia;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrabajadorWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_register_a_worker_in_independent_sections(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $administratorType = TipoUsuarioCh::query()->firstOrCreate([
            'nombre' => User::TIPO_ADMINISTRADOR,
        ]);
        $user = User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => $administratorType->id,
        ]);
        $this->post('/login', [
            'usuario' => $user->usuario,
            'password' => 'password',
        ])->assertRedirect('/inicio');
        $this->assertAuthenticatedAs($user);

        $this->getJson('/api/tipos-sangre')->assertOk()->assertExactJson([]);
        $bloodType = $this->postJson('/api/tipos-sangre', ['nombre' => 'O+'])
            ->assertCreated()
            ->json();

        $workerResponse = $this->postJson('/api/trabajadores', [
            'nt' => 'EMP-WORKFLOW-01',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Lopez',
            'apellido_materno' => 'Garcia',
            'sexo' => 'mujer',
            'nss' => '12345678901',
            'curp' => 'ABCD900101HCHRRR01',
            'rfc' => 'ABCD900101ABC',
            'fecha_nacimiento' => '1990-01-01',
            'lugar_nacimiento' => 'Chihuahua',
            'tipo_sangre_id' => $bloodType['id'],
            'empresa_id' => Empresa::query()->firstOrCreate(
                ['rfc' => 'CSO020520748'],
                [
                    'razon_social' => 'Cavi de Sombrerete S.A. de C.V.',
                    'dom_fiscal' => 'Domicilio de prueba',
                ],
            )->id,
        ])->assertCreated()->assertJsonStructure([
            'id',
            'lugar_nacimiento',
            'tipo_sangre' => ['id', 'nombre'],
        ]);
        $workerId = $workerResponse->json('id');

        $maritalStatus = $this->postJson('/api/estados-civiles', ['nombre' => 'Soltera'])
            ->assertCreated()
            ->json();

        $personalResponse = $this->postJson('/api/informacion-personal', [
            'trabajador_id' => $workerId,
            'estado_civil_id' => $maritalStatus['id'],
            'nombre_conyuge' => null,
            'celular' => '6141234567',
            'telefono' => null,
            'correo' => 'ana@example.test',
            'licencia_conducir' => true,
            'tipo_licencia' => 'Chofer',
        ])->assertCreated()->assertJsonPath('trabajador.id', $workerId);
        $personalId = $personalResponse->json('id');

        $this->postJson('/api/informacion-personal', [
            'trabajador_id' => $workerId,
            'estado_civil_id' => $maritalStatus['id'],
        ])->assertUnprocessable()->assertJsonValidationErrors('trabajador_id');

        $addressResponse = $this->postJson('/api/domicilios', [
            'trabajador_id' => $workerId,
            'direccion' => 'Calle Primera 123',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '31000',
        ])->assertCreated()->assertJsonPath('trabajador.id', $workerId);
        $addressId = $addressResponse->json('id');

        $this->postJson('/api/domicilios', [
            'trabajador_id' => $workerId,
            'direccion' => 'Calle duplicada',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '31000',
        ])->assertUnprocessable()->assertJsonValidationErrors('trabajador_id');

        $contractResponse = $this->postJson('/api/contratos', [
            'trabajador_id' => $workerId,
            'tipo' => 'Indeterminado',
            'fecha_inicio' => '2026-01-01',
            'fecha_termino' => '2026-12-31',
        ])->assertCreated()->assertJsonPath('trabajador.id', $workerId);
        $contractId = $contractResponse->json('id');

        $this->patchJson("/api/informacion-personal/{$personalId}", [
            'celular' => '6147654321',
        ])->assertOk()->assertJsonPath('celular', '6147654321');

        $this->patchJson("/api/domicilios/{$addressId}", [
            'direccion' => 'Calle Segunda 456',
        ])->assertOk()->assertJsonPath('direccion', 'Calle Segunda 456');

        $this->getJson("/api/trabajadores/{$workerId}")
            ->assertOk()
            ->assertJsonPath('id', $workerId)
            ->assertJsonPath('lugar_nacimiento', 'Chihuahua')
            ->assertJsonPath('tipo_sangre.id', $bloodType['id'])
            ->assertJsonMissingPath('informacion_personal')
            ->assertJsonMissingPath('domicilio');

        $this->getJson("/api/contratos/{$contractId}")
            ->assertOk()
            ->assertJsonPath('trabajador.id', $workerId);

        $this->assertDatabaseHas('trabajadors', [
            'id' => $workerId,
            'curp' => 'ABCD900101HCHRRR01',
        ]);
        $this->assertDatabaseHas('informacion_personal', [
            'id' => $personalId,
            'trabajador_id' => $workerId,
            'celular' => '6147654321',
        ]);
        $this->assertDatabaseHas('domicilios', [
            'id' => $addressId,
            'trabajador_id' => $workerId,
            'direccion' => 'Calle Segunda 456',
        ]);
        $this->assertSame($workerId, Trabajador::query()->findOrFail($workerId)->contratos()->firstOrFail()->trabajador_id);
    }
}
