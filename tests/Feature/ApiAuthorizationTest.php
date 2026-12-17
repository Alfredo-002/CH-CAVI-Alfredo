<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Empresa;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_unauthorized_response(): void
    {
        $this->getJson('/api/trabajadores')->assertUnauthorized();
    }

    public function test_authenticated_user_without_view_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/trabajadores')
            ->assertForbidden();
    }

    public function test_view_override_allows_worker_reads_and_does_not_grant_history_access(): void
    {
        $user = $this->manager(User::TIPO_CONSULTA, 'Sistemas');
        $trabajador = Trabajador::factory()->create();
        $this->setPermission($user, 'trabajadores', 'view', true);

        $this->actingAs($user)
            ->getJson('/api/trabajadores')
            ->assertOk()
            ->assertJsonFragment(['id' => $trabajador->id]);

        $this->getJson("/api/trabajadores/{$trabajador->id}")
            ->assertOk()
            ->assertJsonPath('id', $trabajador->id);

        $this->getJson('/api/historial-trabajadores')->assertForbidden();
        $this->setPermission($user, 'historial_laboral', 'view', true);
        $this->getJson('/api/historial-trabajadores')->assertForbidden();

        $this->setPermission($user, 'trabajadores', 'view', false);
        $this->getJson('/api/trabajadores')->assertForbidden();
    }

    public function test_history_crud_requires_history_module_action_overrides(): void
    {
        $user = $this->centralAdmin();
        $trabajador = Trabajador::factory()->create();
        $payload = [
            'trabajador_id' => $trabajador->id,
            'departamento_id' => Departamento::query()->create(['nombre' => 'Departamento'])->id,
            'obra_id' => Obra::query()->create(['nombre' => 'Obra'])->id,
            'puesto_id' => Puesto::query()->create(['nombre' => 'Puesto'])->id,
            'gerencia_trabajador_id' => GerenciaTrabajador::query()->create(['nombre' => 'Gerencia'])->id,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-AUTH-001',
            'activo' => true,
            'correo_laboral' => null,
        ];
        $this->actingAs($user);
        $this->setPermission($user, 'historial_laboral', 'create', false);
        $this->setPermission($user, 'historial_laboral', 'update', false);
        $this->setPermission($user, 'historial_laboral', 'delete', false);
        $this->setPermission($user, 'historial_laboral', 'view', true);

        $this->getJson('/api/historial-trabajadores')->assertOk();
        $this->postJson('/api/historial-trabajadores', $payload)->assertForbidden();

        $this->setPermission($user, 'historial_laboral', 'create', true);
        $this->postJson('/api/historial-trabajadores', array_merge($payload, [
            'gerencia_trabajador_id' => 999999,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['gerencia_trabajador_id']);

        $created = $this->postJson('/api/historial-trabajadores', $payload)->assertCreated();
        $created->assertJsonPath('gerencia_id', null)
            ->assertJsonPath('gerencia_trabajador_id', $payload['gerencia_trabajador_id']);
        $historyId = $created->json('id');

        $this->patchJson("/api/historial-trabajadores/{$historyId}", ['salario_base' => '19000.00'])
            ->assertForbidden();
        $this->setPermission($user, 'historial_laboral', 'update', true);
        $this->patchJson("/api/historial-trabajadores/{$historyId}", ['salario_base' => '19000.00'])
            ->assertOk()
            ->assertJsonPath('salario_base', '19000.00');

        $this->deleteJson("/api/historial-trabajadores/{$historyId}")->assertForbidden();
        $this->setPermission($user, 'historial_laboral', 'delete', true);
        $this->deleteJson("/api/historial-trabajadores/{$historyId}")->assertNoContent();
    }

    public function test_view_without_create_is_forbidden_but_create_override_allows_store(): void
    {
        $user = $this->manager(User::TIPO_ADMINISTRADOR, 'Sistemas');
        $this->setPermission($user, 'trabajadores', 'view', true);
        $this->actingAs($user);

        $this->postJson('/api/trabajadores', $this->workerPayload())
            ->assertForbidden();

        $this->setPermission($user, 'trabajadores', 'create', true);

        $this->postJson('/api/trabajadores', $this->workerPayload())
            ->assertForbidden();

        $this->actingAs($this->centralAdmin())
            ->postJson('/api/trabajadores', $this->workerPayload())
            ->assertCreated();
    }

    public function test_update_and_delete_require_their_own_permissions(): void
    {
        $user = $this->manager(User::TIPO_ADMINISTRADOR, 'Sistemas');
        $trabajador = Trabajador::factory()->create();
        $this->actingAs($user);

        $this->patchJson("/api/trabajadores/{$trabajador->id}", ['nombre' => 'Actualizado'])
            ->assertForbidden();
        $this->setPermission($user, 'trabajadores', 'update', true);
        $this->patchJson("/api/trabajadores/{$trabajador->id}", ['nombre' => 'Actualizado'])
            ->assertForbidden();

        $this->deleteJson("/api/trabajadores/{$trabajador->id}")->assertForbidden();
        $this->setPermission($user, 'trabajadores', 'delete', true);
        $this->deleteJson("/api/trabajadores/{$trabajador->id}")->assertForbidden();

        $this->actingAs($this->centralAdmin())
            ->patchJson("/api/trabajadores/{$trabajador->id}", ['nombre' => 'Actualizado'])
            ->assertOk()
            ->assertJsonPath('nombre', 'Actualizado');
        $this->deleteJson("/api/trabajadores/{$trabajador->id}")->assertNoContent();
    }

    private function manager(string $roleName, string $gerenciaName): User
    {
        return User::factory()->create([
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate(['nombre' => $roleName])->id,
        ]);
    }

    private function centralAdmin(): User
    {
        return User::factory()->create([
            'email' => User::EMAIL_ADMIN_CENTRAL,
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Admin'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate([
                'nombre' => User::TIPO_ADMINISTRADOR,
            ])->id,
        ]);
    }

    private function setPermission(User $user, string $module, string $action, bool $allowed): void
    {
        $user->permissions()->updateOrCreate(
            ['module' => $module, 'action' => $action],
            ['allowed' => $allowed],
        );
    }

    private function workerPayload(): array
    {
        $tipoSangre = TipoSangre::query()->create(['nombre' => 'O+']);

        return [
            'nt' => 'EMP-AUTH-001',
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
