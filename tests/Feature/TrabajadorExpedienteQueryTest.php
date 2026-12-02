<?php

namespace Tests\Feature;

use App\Models\ContactoEmergencia;
use App\Models\Contrato;
use App\Models\Departamento;
use App\Models\Domicilio;
use App\Models\EstadoCivil;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Parentesco;
use App\Models\Puesto;
use App\Models\InformacionPersonal;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrabajadorExpedienteQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_users_without_worker_view_cannot_open_a_worker(): void
    {
        $trabajador = Trabajador::factory()->create();

        $this->getJson("/api/trabajadores/{$trabajador->id}")->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->getJson("/api/trabajadores/{$trabajador->id}")
            ->assertForbidden();
    }

    public function test_worker_view_does_not_expose_sections_without_their_module_permission(): void
    {
        $user = $this->policyUser();
        $trabajador = Trabajador::factory()->create();
        $this->setPermission($user, 'trabajadores', 'view');
        $this->actingAs($user);

        $this->getJson("/api/trabajadores/{$trabajador->id}")
            ->assertOk()
            ->assertJsonPath('id', $trabajador->id)
            ->assertJsonMissingPath('informacion_personal')
            ->assertJsonMissingPath('domicilio');

        $this->getJson("/api/domicilios?trabajador_id={$trabajador->id}")
            ->assertForbidden();
        $this->getJson("/api/informacion-personal?trabajador_id={$trabajador->id}")
            ->assertForbidden();
    }

    public function test_filtered_sections_are_isolated_authorized_and_editable_by_resource_id(): void
    {
        $user = $this->policyUser();
        $trabajador = Trabajador::factory()->create();
        $otroTrabajador = Trabajador::factory()->create();

        foreach (['trabajadores', 'domicilios', 'informacion_personal', 'contratos', 'historial_laboral', 'contactos_emergencia'] as $module) {
            $this->setPermission($user, $module, 'view');
        }
        $this->actingAs($user);

        $this->assertSame([], $this->getJson(
            "/api/domicilios?trabajador_id={$trabajador->id}"
        )->assertOk()->json());
        $this->assertSame([], $this->getJson(
            "/api/informacion-personal?trabajador_id={$trabajador->id}"
        )->assertOk()->json());

        $maritalStatus = EstadoCivil::query()->create(['nombre' => 'Soltero']);
        $informacion = InformacionPersonal::query()->create([
            'trabajador_id' => $trabajador->id,
            'estado_civil_id' => $maritalStatus->id,
            'celular' => '6141111111',
        ]);
        $otroEstadoCivil = EstadoCivil::query()->create(['nombre' => 'Casado']);
        InformacionPersonal::query()->create([
            'trabajador_id' => $otroTrabajador->id,
            'estado_civil_id' => $otroEstadoCivil->id,
            'celular' => '6142222222',
        ]);

        Domicilio::query()->create([
            'trabajador_id' => $trabajador->id,
            'direccion' => 'Calle del trabajador',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '31000',
        ]);
        Domicilio::query()->create([
            'trabajador_id' => $otroTrabajador->id,
            'direccion' => 'Calle de otra persona',
            'colonia' => 'Norte',
            'municipio' => 'Chihuahua',
            'cp' => '31100',
        ]);

        $domicilios = $this->getJson("/api/domicilios?trabajador_id={$trabajador->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.trabajador_id', $trabajador->id)
            ->assertJsonPath('0.trabajador.id', $trabajador->id);
        $domicilioId = $domicilios->json('0.id');

        $this->getJson("/api/domicilios?trabajador_id={$otroTrabajador->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.trabajador_id', $otroTrabajador->id)
            ->assertJsonPath('0.direccion', 'Calle de otra persona');

        $this->getJson("/api/informacion-personal?trabajador_id={$trabajador->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $informacion->id)
            ->assertJsonPath('0.trabajador_id', $trabajador->id)
            ->assertJsonPath('0.estado_civil.id', $maritalStatus->id);

        $contrato = Contrato::query()->create([
            'trabajador_id' => $trabajador->id,
            'tipo' => 'Indeterminado',
            'fecha_inicio' => '2026-01-01',
            'fecha_termino' => '2026-12-31',
        ]);
        Contrato::query()->create([
            'trabajador_id' => $otroTrabajador->id,
            'tipo' => 'Temporal',
            'fecha_inicio' => '2026-02-01',
            'fecha_termino' => '2026-06-30',
        ]);

        $this->getJson("/api/contratos?trabajador_id={$trabajador->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $contrato->id)
            ->assertJsonPath('0.trabajador.id', $trabajador->id);

        $departamento = Departamento::query()->create(['nombre' => 'Operaciones']);
        $obra = Obra::query()->create(['nombre' => 'Obra Norte']);
        $puesto = Puesto::query()->create(['nombre' => 'Técnico']);
        $gerencia = Gerencia::query()->create(['nombre' => 'Gerencia Norte']);
        $historial = HistorialTrabajador::query()->create([
            'trabajador_id' => $trabajador->id,
            'departamento_id' => $departamento->id,
            'obra_id' => $obra->id,
            'puesto_id' => $puesto->id,
            'gerencia_id' => $gerencia->id,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-EXP-001',
            'activo' => true,
            'correo_laboral' => null,
        ]);
        HistorialTrabajador::query()->create([
            'trabajador_id' => $otroTrabajador->id,
            'departamento_id' => $departamento->id,
            'obra_id' => $obra->id,
            'puesto_id' => $puesto->id,
            'gerencia_id' => $gerencia->id,
            'fecha_inicio' => '2026-02-01',
            'fecha_fin' => null,
            'salario_base' => '17000.00',
            'salario_diario' => '550.00',
            'registro_patronal' => 'REG-EXP-002',
            'activo' => true,
            'correo_laboral' => null,
        ]);

        $this->getJson("/api/historial-trabajadores?trabajador_id={$trabajador->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $historial->id)
            ->assertJsonPath('0.trabajador_id', $trabajador->id)
            ->assertJsonPath('0.departamento.id', $departamento->id)
            ->assertJsonPath('0.obra.id', $obra->id)
            ->assertJsonPath('0.puesto.id', $puesto->id)
            ->assertJsonPath('0.gerencia.id', $gerencia->id);

        $parentesco = Parentesco::query()->create(['nombre' => 'Madre']);
        ContactoEmergencia::query()->create([
            'trabajador_id' => $trabajador->id,
            'parentesco_id' => $parentesco->id,
            'emergencia_c' => 'Contacto A',
            'telefono_emergencia' => '6143333333',
        ]);
        ContactoEmergencia::query()->create([
            'trabajador_id' => $otroTrabajador->id,
            'parentesco_id' => $parentesco->id,
            'emergencia_c' => 'Contacto B',
            'telefono_emergencia' => '6144444444',
        ]);

        $this->getJson("/api/contactos-emergencia?trabajador_id={$trabajador->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.emergencia_c', 'Contacto A')
            ->assertJsonPath('0.parentesco.id', $parentesco->id)
            ->assertJsonPath('0.trabajador_id', $trabajador->id);

        $this->setPermission($user, 'domicilios', 'update');
        $this->patchJson("/api/domicilios/{$domicilioId}", [
            'direccion' => 'Dirección actualizada',
        ])->assertOk()
            ->assertJsonPath('id', $domicilioId)
            ->assertJsonPath('direccion', 'Dirección actualizada')
            ->assertJsonPath('trabajador_id', $trabajador->id);

        $this->deleteJson("/api/domicilios/{$domicilioId}")->assertForbidden();
        $this->assertDatabaseHas('domicilios', ['id' => $domicilioId]);

        $this->setPermission($user, 'domicilios', 'delete');
        $this->deleteJson("/api/domicilios/{$domicilioId}")->assertNoContent();
        $this->assertSoftDeleted('domicilios', ['id' => $domicilioId]);
    }

    public function test_worker_filter_rejects_non_integer_and_nonexistent_ids(): void
    {
        $user = $this->policyUser();
        $this->setPermission($user, 'domicilios', 'view');
        $this->actingAs($user);

        $this->getJson('/api/domicilios?trabajador_id=not-an-id')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trabajador_id');

        $this->getJson('/api/domicilios?trabajador_id=999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('trabajador_id');
    }

    private function setPermission(User $user, string $module, string $action): void
    {
        $user->permissions()->updateOrCreate(
            ['module' => $module, 'action' => $action],
            ['allowed' => true],
        );
    }

    private function policyUser(): User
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

        return $user;
    }
}
