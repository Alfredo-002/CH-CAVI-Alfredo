<?php

namespace Tests\Feature;

use App\Livewire\Admin\Usuarios;
use App\Livewire\Usuarios\Permissions;
use App\Models\EstadoCivil;
use App\Models\Gerencia;
use App\Models\InformacionPersonal;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsuariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_central_accounts_cannot_open_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/usuarios')->assertRedirect('/login');

        $this->seed();
        $users = [
            $this->createUser(User::TIPO_CONSULTA, 'Sistemas'),
            $this->createUser(User::TIPO_RECURSOS_HUMANOS, 'Sistemas'),
            $this->createUser(User::TIPO_ADMINISTRADOR, 'Sistemas'),
            $this->createUser(User::TIPO_ADMINISTRADOR, 'Psicología'),
            $this->createUser(User::TIPO_ADMINISTRADOR, 'Reclutamiento'),
        ];

        foreach ($users as $user) {
            foreach (['/admin', '/admin/usuarios'] as $path) {
                $this->actingAs($user)->get($path)->assertForbidden();
            }
        }
    }

    public function test_central_admin_can_open_admin_routes_and_users_route_shows_users_section(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Inicio administrativo');
        $this->actingAs($admin)->get('/admin/usuarios')
            ->assertOk()
            ->assertSee('Consulta, creación y edición de cuentas autorizadas.');

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->set('search', 'admin')
            ->set('perPage', 25)
            ->assertHasNoErrors()
            ->assertSee($admin->name);
    }

    public function test_admin_expedientes_section_is_removed(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->assertDontSee('Expedientes')
            ->call('openSection', 'expedientes')
            ->assertStatus(404);
    }

    public function test_user_information_modal_shows_selected_account_and_effective_permissions_without_mutating_data(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $worker = Trabajador::factory()->create([
            'nombre' => 'Trabajador asociado',
            'apellido_paterno' => 'Prueba',
            'apellido_materno' => 'Usuario',
            'nt' => 'NT-INFO-01',
        ]);
        $target = $this->createUser(User::TIPO_CONSULTA, 'Sistemas', 'consulta-info');
        $target->update(['trabajador_id' => $worker->id]);
        $target->forceFill([
            'two_factor_secret' => 'modal-2fa-secret',
            'two_factor_recovery_codes' => 'modal-recovery-codes',
        ])->save();
        $target->permissions()->create([
            'module' => 'equipos_electronicos',
            'action' => 'view',
            'allowed' => true,
        ]);
        $accountSnapshot = $target->fresh()->getAttributes();
        $permissionsSnapshot = $target->permissions()->get()->toArray();

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('viewInformation', $target->id)
            ->assertSet('viewingId', $target->id)
            ->assertSee($target->name)
            ->assertSee($target->usuario)
            ->assertSee($target->email)
            ->assertSee('Sistemas')
            ->assertSee(User::TIPO_CONSULTA)
            ->assertSee('Trabajador asociado Prueba Usuario')
            ->assertSee('NT-INFO-01')
            ->assertSee('Equipos electrónicos')
            ->assertSee('Consultar')
            ->assertSee($target->created_at->format('d/m/Y H:i'))
            ->assertDontSee($target->password, false)
            ->assertDontSee('modal-2fa-secret', false)
            ->assertDontSee('modal-recovery-codes', false)
            ->assertDontSee('Guardar cambios')
            ->call('closeInformation')
            ->assertSet('viewingId', null);

        $this->assertSame($accountSnapshot, $target->fresh()->getAttributes());
        $this->assertSame($permissionsSnapshot, $target->permissions()->get()->toArray());
    }

    public function test_user_policy_restricts_account_actions_to_central_admin_access(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $consulta = $this->createUser(User::TIPO_CONSULTA, 'Sistemas', 'consulta-policy');

        $this->assertTrue(Gate::forUser($admin)->allows('view', $consulta));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $consulta));
        $this->assertFalse(Gate::forUser($consulta)->allows('view', $consulta));
        $this->assertFalse(Gate::forUser($consulta)->allows('update', $consulta));
    }

    public function test_central_admin_can_create_users_with_required_catalog_fields_and_hashed_password(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('create')
            ->set('form.name', 'Nueva Consulta')
            ->set('form.usuario', 'consulta01')
            ->set('form.email', 'Consulta@Example.test')
            ->set('form.gerencia_id', $gerencia->id)
            ->set('form.tipo_usuario_id', $tipo->id)
            ->set('form.password', 'contraseña-segura-2026')
            ->set('form.password_confirmation', 'contraseña-segura-2026')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('usuario', 'consulta01')->firstOrFail();
        $this->assertSame('consulta@example.test', $user->email);
        $this->assertTrue(Hash::check('contraseña-segura-2026', $user->password));
        $this->assertSame($gerencia->id, $user->gerencia_id);
        $this->assertSame($tipo->id, $user->tipo_usuario_id);
    }

    public function test_selecting_worker_autofills_unique_account_data_without_changing_worker_records(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $worker = Trabajador::factory()->create([
            'nombre' => 'María',
            'apellido_paterno' => 'López',
            'apellido_materno' => 'Ruiz',
        ]);
        $personalInfo = InformacionPersonal::query()->create([
            'trabajador_id' => $worker->id,
            'estado_civil_id' => EstadoCivil::query()->firstOrFail()->id,
            'correo' => 'maria.lopez@example.test',
        ]);
        $workerSnapshot = $worker->fresh()->getAttributes();
        $personalInfoSnapshot = $personalInfo->fresh()->getAttributes();
        $this->createUser(User::TIPO_CONSULTA, 'Sistemas', 'marialopezruiz');
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();

        $component = Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('create')
            ->set('form.trabajador_id', (string) $worker->id)
            ->assertSet('form.name', 'María López Ruiz')
            ->assertSet('form.email', 'maria.lopez@example.test')
            ->assertSet('form.usuario', 'marialopezruiz2')
            ->assertSet('form.password', '')
            ->assertSet('form.password_confirmation', '');

        $component
            ->set('form.gerencia_id', (string) $gerencia->id)
            ->set('form.tipo_usuario_id', (string) $tipo->id)
            ->set('form.password', 'contraseña-segura-2026')
            ->set('form.password_confirmation', 'contraseña-segura-2026')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('trabajador_id', $worker->id)->firstOrFail();
        $this->assertSame('María López Ruiz', $user->name);
        $this->assertSame('maria.lopez@example.test', $user->email);
        $this->assertSame('marialopezruiz2', $user->usuario);
        $this->assertTrue(Hash::check('contraseña-segura-2026', $user->password));
        $this->assertEquals($workerSnapshot, $worker->fresh()->getAttributes());
        $this->assertEquals($personalInfoSnapshot, $personalInfo->fresh()->getAttributes());
    }

    public function test_changing_or_clearing_worker_preserves_manual_account_fields_and_other_selections(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $firstWorker = Trabajador::factory()->create([
            'nombre' => 'Ana',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => 'Luna',
        ]);
        InformacionPersonal::query()->create([
            'trabajador_id' => $firstWorker->id,
            'estado_civil_id' => EstadoCivil::query()->firstOrFail()->id,
            'correo' => 'ana.perez@example.test',
        ]);
        $secondWorker = Trabajador::factory()->create([
            'nombre' => 'Beatriz',
            'apellido_paterno' => 'García',
            'apellido_materno' => 'Soto',
        ]);
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();

        $component = Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('create')
            ->set('form.gerencia_id', (string) $gerencia->id)
            ->set('form.tipo_usuario_id', (string) $tipo->id)
            ->set('form.password', 'clave-manual-segura')
            ->set('form.password_confirmation', 'clave-manual-segura')
            ->set('form.trabajador_id', (string) $firstWorker->id)
            ->set('form.trabajador_id', (string) $secondWorker->id)
            ->assertSet('form.name', 'Beatriz García Soto')
            ->assertSet('form.email', '')
            ->assertSet('form.usuario', 'beatrizgarciasoto')
            ->assertSet('form.gerencia_id', (string) $gerencia->id)
            ->assertSet('form.tipo_usuario_id', (string) $tipo->id)
            ->assertSet('form.password', 'clave-manual-segura')
            ->assertSet('form.password_confirmation', 'clave-manual-segura')
            ->set('form.trabajador_id', '')
            ->assertSet('form.name', '')
            ->assertSet('form.email', '')
            ->assertSet('form.usuario', '')
            ->set('form.trabajador_id', (string) $firstWorker->id)
            ->set('form.name', 'Nombre manual')
            ->set('form.email', 'manual@example.test')
            ->set('form.usuario', 'usuario-manual')
            ->set('form.trabajador_id', '')
            ->assertSet('form.name', 'Nombre manual')
            ->assertSet('form.email', 'manual@example.test')
            ->assertSet('form.usuario', 'usuario-manual');
    }

    public function test_create_validates_catalogs_unique_fields_password_confirmation_and_reserved_admin_email(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();

        Livewire::actingAs($admin)->test(Usuarios::class)->call('create')
            ->set('form.name', 'Sin datos')
            ->set('form.usuario', $admin->usuario)
            ->set('form.email', 'AdminUsers@cavi.com')
            ->set('form.password', 'contraseña-segura-2026')
            ->set('form.password_confirmation', 'diferente')
            ->call('save')
            ->assertHasErrors([
                'form.usuario',
                'form.email',
                'form.gerencia_id',
                'form.tipo_usuario_id',
                'form.password',
            ]);
    }

    public function test_accounts_cannot_be_created_or_changed_to_admin_gerencia(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $adminGerencia = Gerencia::query()->where('nombre', 'Admin')->firstOrFail();
        $target = $this->createUser(User::TIPO_CONSULTA, 'Sistemas', 'target-admin-gerencia');

        Livewire::actingAs($admin)->test(Usuarios::class)->call('create')
            ->set('form.name', 'No central')
            ->set('form.usuario', 'no-central')
            ->set('form.email', 'no-central@example.test')
            ->set('form.gerencia_id', (string) $adminGerencia->id)
            ->set('form.tipo_usuario_id', $target->tipo_usuario_id)
            ->set('form.password', 'contraseña-segura-2026')
            ->set('form.password_confirmation', 'contraseña-segura-2026')
            ->call('save')
            ->assertHasErrors(['form.gerencia_id']);

        Livewire::actingAs($admin)->test(Usuarios::class)->call('edit', $target->id)
            ->set('form.gerencia_id', (string) $adminGerencia->id)
            ->call('save')
            ->assertHasErrors(['form.gerencia_id']);

        $this->assertSame('Sistemas', $target->fresh()->gerencia->nombre);
        $this->assertDatabaseMissing('users', ['email' => 'no-central@example.test']);
    }

    public function test_worker_cannot_be_assigned_to_two_accounts(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $worker = Trabajador::factory()->create();
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $tipo = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();

        User::factory()->create([
            'trabajador_id' => $worker->id,
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $tipo->id,
        ]);

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('create')
            ->set('form.name', 'Duplicado')
            ->set('form.usuario', 'duplicado01')
            ->set('form.email', 'duplicado@example.test')
            ->set('form.trabajador_id', $worker->id)
            ->set('form.gerencia_id', $gerencia->id)
            ->set('form.tipo_usuario_id', $tipo->id)
            ->set('form.password', 'contraseña-segura-2026')
            ->set('form.password_confirmation', 'contraseña-segura-2026')
            ->call('save')
            ->assertHasErrors(['form.trabajador_id']);
    }

    public function test_central_admin_can_edit_users_and_manage_own_password(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $target = $this->createUser(User::TIPO_CONSULTA, 'Sistemas', 'target');
        $oldHash = $target->password;

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('edit', $target->id)
            ->set('form.name', 'Nombre actualizado')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($oldHash, $target->fresh()->password);
        $this->assertSame('Nombre actualizado', $target->fresh()->name);

        Livewire::actingAs($admin)->test(Usuarios::class)
            ->call('edit', $target->id)
            ->set('form.password', 'nueva-clave-segura-2026')
            ->set('form.password_confirmation', 'nueva-clave-segura-2026')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-segura-2026', $target->fresh()->password));
    }

    public function test_central_admin_cannot_change_its_email_gerencia_or_type(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $consulta = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();
        $sistemas = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);

        foreach ([
            ['form.email', 'otro@example.test', 'form.email'],
            ['form.gerencia_id', (string) $sistemas->id, 'form.gerencia_id'],
            ['form.tipo_usuario_id', (string) $consulta->id, 'form.tipo_usuario_id'],
        ] as [$field, $value, $error]) {
            Livewire::actingAs($admin)->test(Usuarios::class)
                ->call('edit', $admin->id)
                ->set($field, $value)
                ->set('form.name', 'Este cambio parcial no debe guardarse')
                ->call('save')
                ->assertHasErrors([$error]);

            $this->assertSame('Jesús Alfredo Grijalva', $admin->fresh()->name);
            $this->assertSame('adminusers@cavi.com', mb_strtolower($admin->fresh()->email));
            $this->assertSame('Admin', $admin->fresh()->gerencia->nombre);
            $this->assertSame(User::TIPO_ADMINISTRADOR, $admin->fresh()->tipoUsuario->nombre);
        }
    }

    public function test_central_admin_login_redirects_through_inicio_to_admin(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();

        $this->post('/login', [
            'usuario' => $admin->usuario,
            'password' => 'password',
        ])->assertRedirect('/inicio');

        $this->assertAuthenticatedAs($admin);
        $this->get('/inicio')->assertRedirect('/admin');
    }

    public function test_inicio_routes_configured_gerencias_to_their_panels(): void
    {
        $this->seed();

        foreach ([
            'Sistemas' => '/sistemas',
            'Psicología' => '/psicologia',
            'Reclutamiento' => '/reclutamiento',
        ] as $gerencia => $path) {
            $user = $this->createUser(User::TIPO_CONSULTA, $gerencia);
            $this->actingAs($user)->get('/inicio')->assertRedirect($path);
        }
    }

    public function test_created_account_can_login_and_distributes_by_gerencia(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Psicología']);
        $tipo = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();

        Livewire::actingAs($admin)->test(Usuarios::class)->call('create')
            ->set('form.name', 'Psicóloga')
            ->set('form.usuario', 'psicologia01')
            ->set('form.email', 'psicologia@example.test')
            ->set('form.gerencia_id', $gerencia->id)
            ->set('form.tipo_usuario_id', $tipo->id)
            ->set('form.password', 'contraseña-segura-2026')
            ->set('form.password_confirmation', 'contraseña-segura-2026')
            ->call('save')
            ->assertHasNoErrors();

        auth()->logout();
        $this->post('/login', [
            'usuario' => 'psicologia01',
            'password' => 'contraseña-segura-2026',
        ])->assertRedirect('/inicio');

        $this->get('/inicio')->assertRedirect('/psicologia');
    }

    public function test_existing_permissions_screen_remains_protected_and_usable_by_central_admin(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $target = $this->createUser(User::TIPO_CONSULTA, 'Sistemas', 'target-permisos');

        $this->actingAs($target)->get('/usuarios/permisos')->assertForbidden();

        Livewire::actingAs($admin)->test(Permissions::class, ['user' => $target->id])
            ->assertSet('selectedUserId', $target->id);
    }

    public function test_admin_view_does_not_expose_two_factor_secrets(): void
    {
        $this->seed();
        $admin = $this->createCentralAdmin();
        $admin->forceFill([
            'two_factor_secret' => 'super-secret',
            'two_factor_recovery_codes' => 'secret-codes',
        ])->save();

        $this->actingAs($admin)->get('/admin/usuarios')
            ->assertOk()
            ->assertDontSee('super-secret', false)
            ->assertDontSee('secret-codes', false);
    }

    private function createUser(string $roleName, string $gerenciaName, ?string $suffix = null): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);
        $role = TipoUsuarioCh::query()->where('nombre', $roleName)->firstOrFail();
        $tag = $suffix ?? strtolower(str_replace(' ', '-', $roleName)).'-'.fake()->unique()->numerify('###');

        return User::factory()->create([
            'name' => $roleName.' Usuario',
            'usuario' => substr($tag, 0, 20),
            'email' => $tag.'@example.test',
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }

    private function createCentralAdmin(): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Admin']);
        $role = TipoUsuarioCh::query()->firstOrCreate([
            'nombre' => User::TIPO_ADMINISTRADOR,
        ]);

        return User::factory()->create([
            'name' => 'Jesús Alfredo Grijalva',
            'usuario' => 'admin-central',
            'email' => 'adminusers@cavi.com',
            'password' => Hash::make('password'),
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }
}
