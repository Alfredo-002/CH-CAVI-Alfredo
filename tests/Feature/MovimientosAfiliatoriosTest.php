<?php

namespace Tests\Feature;

use App\Livewire\ConsultaGlobal\Expediente as ConsultaGlobalExpediente;
use App\Livewire\Nominas\Inicio as NominasInicio;
use App\Models\Empresa;
use App\Models\Gerencia;
use App\Models\MovimientoAfiliatorio;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MovimientosAfiliatoriosTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_form_saves_selected_worker_and_company_and_lists_six_columns(): void
    {
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $currentCompany = $this->company('Empresa actual');
        $movementCompany = $this->company('Empresa del movimiento');
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-MOV-01',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Prueba',
            'empresa_id' => $currentCompany->id,
        ]);
        $worker->movimientosAfiliatorios()->create([
            'empresa_id' => $movementCompany->id,
            'tipo' => 'Baja',
            'fecha_movimiento' => '2026-06-01',
            'registro_patronal' => 'RP-MOV-OLD',
        ]);

        $component = Livewire::actingAs($user)->test(NominasInicio::class)
            ->call('openSection', 'movimientos-afiliatorios')
            ->call('openAffiliationMovementForm')
            ->assertSet('affiliationMovementForm.fecha_movimiento', '')
            ->assertSee('Alta')
            ->assertSee('Baja')
            ->assertDontSee('Modificación salarial')
            ->assertDontSee('Reingreso')
            ->assertDontSee('Cambio de empresa')
            ->assertDontSee('wire:model="affiliationMovementForm.salario"', false)
            ->assertDontSee('wire:model="affiliationMovementForm.observaciones"', false)
            ->set('movementWorkerSearch', $worker->nt)
            ->assertSee($worker->nt)
            ->assertViewHas('movementWorkers', fn ($workers): bool => $workers->pluck('id')->contains($worker->id))
            ->assertViewHas('empresas', fn ($companies): bool => $companies->pluck('id')->contains($movementCompany->id))
            ->assertSee($movementCompany->razon_social)
            ->set('affiliationMovementForm.trabajador_id', (string) $worker->id)
            ->assertSet('affiliationMovementForm.empresa_id', '')
            ->assertSet('affiliationMovementForm.registro_patronal', '')
            ->set('affiliationMovementForm.empresa_id', (string) $movementCompany->id)
            ->set('affiliationMovementForm.tipo', 'Alta')
            ->set('affiliationMovementForm.fecha_movimiento', '2026-06-14')
            ->set('affiliationMovementForm.registro_patronal', 'RP-MOV-01')
            ->call('saveAffiliationMovement')
            ->assertHasNoErrors();

        $movement = MovimientoAfiliatorio::query()
            ->where('registro_patronal', 'RP-MOV-01')
            ->sole();
        $this->assertDatabaseCount('movimientos_afiliatorios', 2);
        $this->assertSame($worker->id, $movement->trabajador_id);
        $this->assertSame($movementCompany->id, $movement->empresa_id);
        $this->assertSame('Alta', $movement->tipo);
        $this->assertSame('2026-06-14', $movement->fecha_movimiento->toDateString());
        $this->assertSame('RP-MOV-01', $movement->registro_patronal);
        $this->assertNull($movement->salario);
        $this->assertNull($movement->observaciones);
        $this->assertSame($currentCompany->id, $worker->fresh()->empresa_id);
        $this->assertSame(0, $worker->historialLaboral()->count());
        $this->assertSame(['Alta', 'Baja'], MovimientoAfiliatorio::TIPOS);

        $html = $component->html();
        $this->assertSame(2, substr_count($html, '<article'));
        $this->assertLessThan(strpos($html, 'RP-MOV-OLD'), strpos($html, 'RP-MOV-01'));
        $this->assertStringNotContainsString('<table', $html);
        $this->assertStringNotContainsString('overflow-x-auto', $html);
        $this->assertStringContainsString('NT del trabajador', $html);
        $this->assertStringContainsString('Nombre completo', $html);
        $this->assertStringContainsString('Empresa', $html);
        $this->assertStringContainsString('Registro patronal', $html);
        $this->assertStringContainsString('Fecha del movimiento', $html);
        $this->assertStringContainsString('bg-emerald-100', $html);
        $this->assertStringContainsString('bg-rose-100', $html);
    }

    public function test_payroll_backend_requires_worker_company_type_and_date_and_rejects_old_types(): void
    {
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();
        $company = $this->company('Empresa validación');

        $component = Livewire::actingAs($user)->test(NominasInicio::class)
            ->call('openSection', 'movimientos-afiliatorios')
            ->call('openAffiliationMovementForm')
            ->call('saveAffiliationMovement')
            ->assertHasErrors([
                'affiliationMovementForm.trabajador_id',
                'affiliationMovementForm.empresa_id',
                'affiliationMovementForm.tipo',
                'affiliationMovementForm.fecha_movimiento',
            ])
            ->set('affiliationMovementForm.trabajador_id', (string) $worker->id)
            ->set('affiliationMovementForm.empresa_id', (string) $company->id)
            ->set('affiliationMovementForm.tipo', 'Modificación salarial')
            ->set('affiliationMovementForm.fecha_movimiento', '2026-06-15')
            ->call('saveAffiliationMovement')
            ->assertHasErrors(['affiliationMovementForm.tipo'])
            ->set('affiliationMovementForm.tipo', 'Alta')
            ->set('affiliationMovementForm.empresa_id', (string) ($company->id + 100000))
            ->call('saveAffiliationMovement')
            ->assertHasErrors(['affiliationMovementForm.empresa_id'])
            ->set('affiliationMovementForm.empresa_id', (string) $company->id)
            ->set('affiliationMovementForm.trabajador_id', (string) ($worker->id + 100000))
            ->call('saveAffiliationMovement')
            ->assertHasErrors(['affiliationMovementForm.trabajador_id']);

        $this->assertDatabaseCount('movimientos_afiliatorios', 0);
    }

    public function test_global_expediente_shows_all_historical_movements_and_contracts_read_only(): void
    {
        Storage::fake('local');
        $currentCompany = $this->company('Empresa actual global');
        $historicalCompany = $this->company('Empresa histórica global');
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-GLOBAL-MOV-01',
            'empresa_id' => $currentCompany->id,
        ]);
        $contractDocument = 'contratos/documentos/expediente-global.pdf';
        Storage::disk('local')->put($contractDocument, '%PDF test');
        $worker->contratos()->create([
            'tipo' => 'BASE',
            'fecha_registro' => '2026-06-01',
            'documento_path' => $contractDocument,
        ]);

        $historicalMovement = null;
        foreach (range(0, 10) as $daysAgo) {
            $historicalMovement = $worker->movimientosAfiliatorios()->create([
                'empresa_id' => $historicalCompany->id,
                'tipo' => $daysAgo === 10 ? 'Cambio de empresa' : ($daysAgo % 2 === 0 ? 'Alta' : 'Baja'),
                'fecha_movimiento' => today()->subDays($daysAgo)->toDateString(),
                'registro_patronal' => 'RP-HIST-'.$daysAgo,
                'salario' => $daysAgo === 10 ? '800.00' : null,
                'observaciones' => $daysAgo === 10 ? 'Historial conservado' : null,
            ]);
        }

        $user = $this->user(Gerencia::CONSULTA_GLOBAL, User::TIPO_CONSULTA);
        $this->assertTrue($user->can('viewAny', MovimientoAfiliatorio::class));
        $this->assertFalse($user->can('create', MovimientoAfiliatorio::class));
        $this->assertFalse($user->can('update', $historicalMovement));
        $this->assertFalse($user->can('delete', $historicalMovement));

        $component = Livewire::actingAs($user)
            ->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'contratos')
            ->assertSee('Tipo de contrato')
            ->assertSee('Fecha de registro')
            ->assertSee('Ver contrato')
            ->call('selectSection', 'movimientos-afiliatorios')
            ->assertSee('Tipo de movimiento')
            ->assertSee($historicalCompany->razon_social)
            ->assertSee('RP-HIST-0')
            ->assertSee('NT del trabajador')
            ->assertSee('Nombre completo')
            ->assertSee('Fecha del movimiento')
            ->assertDontSee($currentCompany->razon_social)
            ->assertDontSee('Salario')
            ->assertDontSee('Observaciones')
            ->assertDontSee('RFC');

        $html = $component->html();
        $this->assertSame(10, substr_count($html, '<article'));
        $this->assertStringNotContainsString('<table', $html);
        $this->assertStringNotContainsString('overflow-x-auto', $html);
        $this->assertStringContainsString('lg:grid-cols-2', $html);
        $this->assertStringContainsString('bg-white', $html);
        $this->assertStringContainsString('bg-emerald-100', $html);
        $this->assertStringContainsString('bg-rose-100', $html);

        $this->assertDatabaseHas('movimientos_afiliatorios', [
            'id' => $historicalMovement->id,
            'tipo' => 'Cambio de empresa',
            'salario' => '800.00',
            'observaciones' => 'Historial conservado',
        ]);

        $component->call('gotoPage', 2)
            ->assertSee('RP-HIST-10')
            ->assertSee('Empresa histórica global');
    }

    public function test_global_expediente_shows_empty_message_without_empty_cards(): void
    {
        $worker = Trabajador::factory()->create();
        $user = $this->user(Gerencia::CONSULTA_GLOBAL, User::TIPO_CONSULTA);

        Livewire::actingAs($user)
            ->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'movimientos-afiliatorios')
            ->assertSee('No hay movimientos afiliatorios registrados')
            ->assertDontSee('<article', false);
    }

    private function company(string $name): Empresa
    {
        static $counter = 0;
        $counter++;

        return Empresa::query()->create([
            'razon_social' => $name,
            'rfc' => sprintf('MOV%09d', $counter),
            'dom_fiscal' => 'Domicilio de prueba',
        ]);
    }

    private function user(string $gerencia, string $role): User
    {
        return User::factory()->create([
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => $gerencia])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate(['nombre' => $role])->id,
        ]);
    }
}
