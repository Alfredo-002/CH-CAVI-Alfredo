<?php

namespace Tests\Feature;

use App\Livewire\Trabajadores\Index;
use App\Models\Domicilio;
use App\Models\EstadoCivil;
use App\Models\Gerencia;
use App\Models\TipoUsuarioCh;
use App\Models\TipoSangre;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticatedTrabajadoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_records_require_an_authorized_login_and_public_registration_is_disabled(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('name="usuario"', false)
            ->assertDontSee('name="email"', false);
        $this->get('/trabajadores')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_authorized_user_can_login_and_logout(): void
    {
        $user = $this->centralAdmin();
        $passwordHash = $user->password;

        $this->post('/login', [
            'usuario' => $user->usuario,
            'password' => 'password',
        ])->assertRedirect('/inicio');

        $this->assertAuthenticatedAs($user);
        $this->assertSame($passwordHash, $user->fresh()->password);
        $this->get('/trabajadores')->assertOk();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_email_is_not_accepted_as_the_login_identifier(): void
    {
        $user = $this->centralAdmin();

        $this->post('/login', [
            'usuario' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('usuario');

        $this->assertGuest();
    }

    public function test_authorized_account_can_be_provisioned_from_the_console(): void
    {
        $this->seed();
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $consulta = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();

        $this->artisan('users:create')
            ->expectsQuestion('Nombre', 'Personal de RH')
            ->expectsQuestion('Usuario', 'personal-rh')
            ->expectsQuestion('Correo', 'rh@example.test')
            ->expectsQuestion('ID del trabajador (opcional)', '')
            ->expectsQuestion('ID de la gerencia (opcional)', (string) $gerencia->id)
            ->expectsQuestion('ID del tipo de usuario (opcional)', (string) $consulta->id)
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'contraseña-segura-2026')
            ->expectsQuestion('Confirma la contraseña', 'contraseña-segura-2026')
            ->expectsOutput('La cuenta autorizada quedó creada.')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'rh@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('contraseña-segura-2026', $user->password));
        $this->assertSame('personal-rh', $user->usuario);
        $this->assertSame(User::TIPO_CONSULTA, $user->tipoUsuario->nombre);
    }

    public function test_console_rejects_assigning_the_legacy_hr_type(): void
    {
        $this->seed();
        $gerencia = Gerencia::query()->where('nombre', 'Nóminas')->firstOrFail();
        $legacyType = TipoUsuarioCh::query()->where('nombre', User::TIPO_RECURSOS_HUMANOS)->firstOrFail();

        $this->artisan('users:create')
            ->expectsQuestion('Nombre', 'Cuenta legacy')
            ->expectsQuestion('Usuario', 'cuenta-legacy')
            ->expectsQuestion('Correo', 'legacy@example.test')
            ->expectsQuestion('ID del trabajador (opcional)', '')
            ->expectsQuestion('ID de la gerencia (opcional)', (string) $gerencia->id)
            ->expectsQuestion('ID del tipo de usuario (opcional)', (string) $legacyType->id)
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'contraseña-segura-2026')
            ->expectsQuestion('Confirma la contraseña', 'contraseña-segura-2026')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'legacy@example.test']);
    }

    public function test_authorized_user_can_edit_an_existing_worker_with_one_address(): void
    {
        $this->seed();
        $user = $this->centralAdmin();
        $ids = [
            'tipo_sangre_id' => TipoSangre::query()->where('nombre', 'O+')->value('id'),
            'estado_civil_id' => EstadoCivil::query()->where('nombre', 'Soltero')->value('id'),
        ];
        $trabajador = Trabajador::factory()->create([
            'lugar_nacimiento' => 'Chihuahua',
            'tipo_sangre_id' => $ids['tipo_sangre_id'],
        ]);
        $trabajador->informacionPersonal()->create([
            'estado_civil_id' => $ids['estado_civil_id'],
            'celular' => '6141234567',
        ]);
        $trabajador->domicilio()->create([
            'direccion' => 'Calle Primera 123',
            'colonia' => 'Centro',
            'municipio' => 'Chihuahua',
            'cp' => '01234',
        ]);

        Livewire::actingAs($user)->test(Index::class)
            ->call('edit', $trabajador->id)
            ->assertSet('form.nt', $trabajador->nt)
            ->set('form.nt', $trabajador->nt)
            ->set('form.nombre', $trabajador->nombre)
            ->set('form.apellido_paterno', $trabajador->apellido_paterno)
            ->set('form.apellido_materno', $trabajador->apellido_materno)
            ->set('form.sexo', $trabajador->sexo)
            ->set('form.nss', $trabajador->nss)
            ->set('form.curp', $trabajador->curp)
            ->set('form.rfc', $trabajador->rfc)
            ->set('form.fecha_nacimiento', $trabajador->fecha_nacimiento->format('Y-m-d'))
            ->set('form.lugar_nacimiento', $trabajador->lugar_nacimiento)
            ->set('form.tipo_sangre_id', $trabajador->tipo_sangre_id)
            ->set('form.direccion', 'Calle Segunda 456')
            ->set('form.cp', '31000')
            ->call('saveEdit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('domicilios', [
            'trabajador_id' => $trabajador->id,
            'direccion' => 'Calle Segunda 456',
            'cp' => '31000',
        ]);
        $this->assertSame(1, Domicilio::query()->where('trabajador_id', $trabajador->id)->count());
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
}
