<?php

namespace Tests\Feature;

use App\Livewire\ConsultaGlobal\Expediente as ConsultaGlobalExpediente;
use App\Livewire\Psicologia\Inicio as PsicologiaInicio;
use App\Models\Gerencia;
use App\Models\Sancion;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PsicologiaSancionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_psychology_admin_can_register_sanction_with_optional_attachment(): void
    {
        Storage::fake('local');
        $user = $this->userInGerencia('Psicología', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create(['nt' => 'PSI-SAN-001']);
        $workerUpdatedAt = $worker->getRawOriginal('updated_at');

        $component = Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'sanciones')
            ->assertSee('Sanciones')
            ->assertSee('Registrar sanción')
            ->call('createSancion')
            ->assertSee('Acta administrativa')
            ->assertSee('Acta de hechos')
            ->assertSee('Carta compromiso')
            ->assertSee('Contrato')
            ->assertSee('Exhorto')
            ->set('sancionTrabajadorId', $worker->id)
            ->set('sancionFecha', today()->subDay()->toDateString())
            ->set('sancionTipo', 'Acta administrativa')
            ->set('sancionMotivo', 'Incumplimiento del procedimiento interno.')
            ->set('sancionAdjunto', UploadedFile::fake()->create('acta.pdf', 150, 'application/pdf'))
            ->call('saveSancion')
            ->assertHasNoErrors()
            ->assertSee('Incumplimiento del procedimiento interno.')
            ->assertSee('Ver documento');

        $sanction = Sancion::query()->sole();
        $this->assertSame($worker->id, $sanction->trabajador_id);
        $this->assertSame('Acta administrativa', $sanction->tipo);
        $this->assertSame(today()->subDay()->toDateString(), $sanction->fecha->toDateString());
        $this->assertSame('Incumplimiento del procedimiento interno.', $sanction->motivo);
        $this->assertStringStartsWith('sanciones/adjuntos/', $sanction->adjunto);
        Storage::disk('local')->assertExists($sanction->adjunto);
        $workerAfter = $worker->fresh();
        $this->assertSame('PSI-SAN-001', $workerAfter->nt);
        $this->assertSame($workerUpdatedAt, $workerAfter->getRawOriginal('updated_at'));
        $this->assertSame(0, $worker->historialLaboral()->count());

        $component->call('createSancion')
            ->set('sancionTrabajadorId', $worker->id)
            ->set('sancionFecha', today()->toDateString())
            ->set('sancionTipo', 'Exhorto')
            ->set('sancionMotivo', 'Registro sin documento adjunto.')
            ->call('saveSancion')
            ->assertHasNoErrors();

        $this->assertSame(2, $worker->sanciones()->count());
        $this->assertNull($worker->sanciones()->where('tipo', 'Exhorto')->sole()->adjunto);
    }

    public function test_sanction_fields_and_attachment_are_validated_on_the_backend(): void
    {
        Storage::fake('local');
        $user = $this->userInGerencia('Psicología', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();

        $component = Livewire::actingAs($user)->test(PsicologiaInicio::class)
            ->call('openSection', 'sanciones')
            ->call('createSancion')
            ->set('sancionTrabajadorId', null)
            ->set('sancionFecha', '')
            ->set('sancionTipo', 'Tipo fuera de catálogo')
            ->set('sancionMotivo', '')
            ->set('sancionAdjunto', UploadedFile::fake()->create('archivo.exe', 100, 'application/octet-stream'))
            ->call('saveSancion')
            ->assertHasErrors([
                'sancionTrabajadorId',
                'sancionFecha',
                'sancionTipo',
                'sancionMotivo',
                'sancionAdjunto',
            ]);

        $this->assertSame(0, Sancion::query()->count());

        $component->set('sancionTrabajadorId', $worker->id)
            ->set('sancionFecha', today()->toDateString())
            ->set('sancionTipo', 'Acta de hechos')
            ->set('sancionMotivo', 'Motivo válido.')
            ->set('sancionAdjunto', UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf'))
            ->call('saveSancion')
            ->assertHasErrors(['sancionAdjunto']);

        $component->set('sancionAdjunto', null)
            ->call('saveSancion')
            ->assertHasNoErrors();
        $this->assertSame(1, Sancion::query()->count());
    }

    public function test_global_can_view_sanctions_and_documents_but_cannot_modify_them(): void
    {
        Storage::fake('local');
        $user = $this->userInGerencia(Gerencia::CONSULTA_GLOBAL, User::TIPO_CONSULTA);
        $worker = Trabajador::factory()->create(['nt' => 'GLOBAL-SAN-001']);
        $path = 'sanciones/adjuntos/global.pdf';
        Storage::disk('local')->put($path, 'documento de sancion');
        $sanction = $worker->sanciones()->create([
            'fecha' => today()->toDateString(),
            'tipo' => 'Carta compromiso',
            'motivo' => 'Motivo visible en expediente.',
            'adjunto' => $path,
        ]);

        $this->assertTrue($user->can('viewAny', Sancion::class));
        $this->assertTrue($user->can('view', $sanction));
        $this->assertFalse($user->can('create', Sancion::class));
        $this->assertFalse($user->can('update', $sanction));
        $this->assertFalse($user->can('delete', $sanction));

        Livewire::actingAs($user)->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'sanciones')
            ->assertSee('Carta compromiso')
            ->assertSee('Motivo visible en expediente.')
            ->assertSee(route('sanciones.adjunto', $sanction), false);

        $this->actingAs($user)->get(route('sanciones.adjunto', $sanction))
            ->assertOk()
            ->assertStreamedContent('documento de sancion');
        $this->actingAs($user)->patchJson("/api/sanciones/{$sanction->id}", [
            'motivo' => 'Intento de modificación.',
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/sanciones/{$sanction->id}")->assertForbidden();

        $this->assertSame('Motivo visible en expediente.', $sanction->fresh()->motivo);
    }

    public function test_consultation_psychology_is_read_only_and_other_gerencias_have_no_access(): void
    {
        $psychologyAdmin = $this->userInGerencia('Psicología', User::TIPO_ADMINISTRADOR);
        $consultation = $this->userInGerencia('Psicología', User::TIPO_CONSULTA);
        $otherManagement = $this->userInGerencia('Sistemas', User::TIPO_ADMINISTRADOR);

        $this->assertTrue($psychologyAdmin->can('create', Sancion::class));
        $this->assertFalse($psychologyAdmin->can('update', new Sancion()));
        $this->assertFalse($psychologyAdmin->can('delete', new Sancion()));
        $this->assertTrue($consultation->can('viewAny', Sancion::class));
        $this->assertFalse($consultation->can('create', Sancion::class));
        $this->assertFalse($consultation->can('update', new Sancion()));
        Livewire::actingAs($consultation)->test(PsicologiaInicio::class)
            ->call('openSection', 'sanciones')
            ->assertDontSee('Registrar sanción')
            ->call('createSancion')
            ->assertForbidden();

        $this->assertFalse($otherManagement->can('viewAny', Sancion::class));
        $this->assertFalse($otherManagement->can('create', Sancion::class));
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
