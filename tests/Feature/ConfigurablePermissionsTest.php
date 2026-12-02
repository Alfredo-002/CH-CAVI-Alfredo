<?php

namespace Tests\Feature;

use App\Livewire\Trabajadores\HistorialLaboral;
use App\Livewire\Usuarios\Permissions;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConfigurablePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_override_and_restore_one_users_module_permissions(): void
    {
        $this->seed();

        $admin = $this->centralAdmin();
        $consulta = $this->userWithRole(User::TIPO_CONSULTA, 'consulta', 'Sistemas');

        $this->actingAs($consulta)->get('/usuarios/permisos')->assertForbidden();

        $permissions = Livewire::actingAs($admin)
            ->test(Permissions::class)
            ->set('selectedUserId', $consulta->id)
            ->assertSet('matrix.trabajadores.update', false)
            ->set('matrix.trabajadores.update', true)
            ->call('save')
            ->assertHasErrors(['matrix.trabajadores.update']);

        $consulta->permissions()->updateOrCreate(
            ['module' => 'trabajadores', 'action' => 'create'],
            ['allowed' => true],
        );
        $this->assertFalse($consulta->fresh()->canAccess('trabajadores', 'update'));
        $this->assertFalse($consulta->fresh()->canAccess('trabajadores', 'create'));
        $this->assertTrue($consulta->fresh()->canAccess('trabajadores', 'view'));
        $this->assertFalse($consulta->fresh()->canAccess('historial_laboral', 'view'));
        $this->assertFalse($consulta->fresh()->canAccess('unknown', 'delete'));

        Livewire::actingAs($admin)->test(Permissions::class)
            ->set('selectedUserId', $consulta->id)
            ->set('matrix.trabajadores.view', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($consulta->fresh()->canAccess('trabajadores', 'view'));

        Livewire::actingAs($admin)->test(Permissions::class)
            ->set('selectedUserId', $consulta->id)
            ->call('restoreDefaults')
            ->assertHasNoErrors();

        $this->assertTrue($consulta->fresh()->canAccess('trabajadores', 'view'));
        $this->assertFalse($consulta->fresh()->canAccess('trabajadores', 'update'));
    }

    public function test_legacy_hr_is_read_only_disabled_and_payroll_only_views_history(): void
    {
        $this->seed();

        $admin = $this->centralAdmin();
        $legacyHr = $this->userWithRole(User::TIPO_RECURSOS_HUMANOS, 'hr', 'Nóminas');
        $trabajador = Trabajador::factory()->create();
        $history = $trabajador->historialLaboral()->create($this->historyData());

        $legacyHr->permissions()->create([
            'module' => 'incapacidades',
            'action' => 'create',
            'allowed' => true,
        ]);
        $this->assertFalse($legacyHr->fresh()->canAccess('incapacidades', 'create'));
        $this->actingAs($legacyHr)->get(route('trabajadores.historial-laboral', $trabajador))->assertForbidden();
        $this->actingAs($legacyHr)->get('/usuarios/permisos')->assertForbidden();

        $payrollAdmin = $this->userWithRole(User::TIPO_ADMINISTRADOR, 'payroll', 'Nóminas');
        $this->assertTrue($payrollAdmin->can('view', $history));
        $this->assertFalse($payrollAdmin->can('delete', $history));

        Livewire::actingAs($admin)->test(Permissions::class)
            ->set('selectedUserId', $payrollAdmin->id)
            ->set('matrix.historial_laboral.delete', true)
            ->call('save')
            ->assertHasErrors(['matrix.historial_laboral.delete']);

        Livewire::actingAs($payrollAdmin)
            ->test(HistorialLaboral::class, ['trabajador' => $trabajador])
            ->call('delete', $history->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted('historial_trabajadores', ['id' => $history->id]);
    }

    public function test_history_records_can_be_created_and_updated_through_the_worker_relation(): void
    {
        $this->seed();

        $admin = $this->centralAdmin();
        $trabajador = Trabajador::factory()->create();
        $gerencia = Gerencia::query()->create(['nombre' => 'Operaciones']);
        $departamento = Departamento::query()->create(['nombre' => 'Mantenimiento']);
        $obra = Obra::query()->create(['nombre' => 'Obra Norte']);
        $puesto = Puesto::query()->create(['nombre' => 'Técnico']);

        $component = Livewire::actingAs($admin)
            ->test(HistorialLaboral::class, ['trabajador' => $trabajador])
            ->set('form.gerencia_id', $gerencia->id)
            ->set('form.departamento_id', $departamento->id)
            ->set('form.obra_id', $obra->id)
            ->set('form.puesto_id', $puesto->id)
            ->set('form.fecha_inicio', '2026-01-01')
            ->set('form.fecha_fin', '')
            ->set('form.salario_base', '18000.00')
            ->set('form.salario_diario', '600.00')
            ->set('form.registro_patronal', 'REG-001')
            ->set('form.activo', true)
            ->set('form.correo_laboral', 'tecnico@example.test')
            ->call('save')
            ->assertHasNoErrors();

        $history = HistorialTrabajador::query()->sole();

        $component->call('edit', $history->id)
            ->set('form.salario_base', '19500.00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('19500.00', $history->fresh()->salario_base);
        $this->assertSame($trabajador->id, $history->fresh()->trabajador_id);
    }

    private function userWithRole(string $roleName, string $username, string $gerenciaName): User
    {
        $role = TipoUsuarioCh::query()->where('nombre', $roleName)->firstOrFail();
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);

        return User::factory()->create([
            'usuario' => $username,
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }

    private function centralAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Admin']);
        $role = TipoUsuarioCh::query()->firstOrCreate([
            'nombre' => User::TIPO_ADMINISTRADOR,
        ]);

        return User::factory()->create([
            'name' => 'Jesús Alfredo Grijalva',
            'usuario' => 'admin-central',
            'email' => 'AdminUsers@cavi.com',
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }

    private function historyData(): array
    {
        return [
            'gerencia_id' => Gerencia::query()->create(['nombre' => 'Operaciones'])->id,
            'departamento_id' => Departamento::query()->create(['nombre' => 'Mantenimiento'])->id,
            'obra_id' => Obra::query()->create(['nombre' => 'Obra Norte'])->id,
            'puesto_id' => Puesto::query()->create(['nombre' => 'Técnico'])->id,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'salario_base' => '18000.00',
            'salario_diario' => '600.00',
            'registro_patronal' => 'REG-001',
            'activo' => true,
            'correo_laboral' => null,
        ];
    }
}
