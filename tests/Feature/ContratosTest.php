<?php

namespace Tests\Feature;

use App\Livewire\ConsultaGlobal\Expediente as ConsultaGlobalExpediente;
use App\Livewire\Nominas\Inicio as NominasInicio;
use App\Livewire\Trabajadores\Expediente as TrabajadorExpediente;
use App\Models\Contrato;
use App\Models\Gerencia;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContratosTest extends TestCase
{
    use RefreshDatabase;

    public function test_nominas_form_registers_contracts_with_or_without_a_document_and_shows_five_columns(): void
    {
        Storage::fake('local');
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create([
            'nt' => 'NT-CONTRATO-01',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Prueba',
        ]);

        $component = Livewire::actingAs($user)->test(NominasInicio::class)
            ->call('openSection', 'contratos')
            ->call('openContractForm')
            ->assertSee('Nuevo contrato')
            ->assertSee('Fecha de registro')
            ->assertSee('Adjuntar contrato')
            ->assertSee('máximo 20 MB')
            ->assertDontSee('Fecha de inicio')
            ->assertDontSee('Fecha de término')
            ->assertSet('contractForm.fecha_registro', '')
            ->set('contractWorkerSearch', $worker->nt)
            ->assertSee($worker->nt)
            ->set('contractForm.trabajador_id', (string) $worker->id)
            ->set('contractForm.tipo', 'Obra determinada')
            ->set('contractForm.fecha_registro', '2026-03-18')
            ->call('saveContract')
            ->assertHasNoErrors();

        $contract = Contrato::query()->sole();
        $this->assertSame('2026-03-18', $contract->fecha_registro->toDateString());
        $this->assertNull($contract->fecha_inicio);
        $this->assertNull($contract->fecha_termino);
        $this->assertNull($contract->documento_path);

        $component->call('editContract', $contract->id)
            ->assertSet('contractForm.fecha_registro', '2026-03-18')
            ->assertDontSee('Fecha de término')
            ->set('contractForm.fecha_registro', '2026-03-21')
            ->call('saveContract')
            ->assertHasNoErrors();
        $this->assertSame('2026-03-21', $contract->fresh()->fecha_registro->toDateString());

        $html = $component->html();
        preg_match('/<thead[^>]*>.*?<tr[^>]*>(.*?)<\/tr>/s', $html, $header);
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $header[1], $columnMatches);
        $this->assertSame(
            ['NT', 'Trabajador', 'Tipo', 'Fecha registro', 'Acciones'],
            array_map(static fn (string $column): string => trim(strip_tags($column)), $columnMatches[1]),
        );

        $component->call('openContractForm')
            ->set('contractForm.trabajador_id', (string) $worker->id)
            ->set('contractForm.tipo', 'BASE')
            ->set('contractForm.fecha_registro', '2026-04-02')
            ->set('contractForm.documento', UploadedFile::fake()->create('contrato.pdf', 150, 'application/pdf'))
            ->call('saveContract')
            ->assertHasNoErrors();

        $withDocument = Contrato::query()->latest('id')->firstOrFail();
        $this->assertNotNull($withDocument->documento_path);
        Storage::disk('local')->assertExists($withDocument->documento_path);

        $component->call('showContractDetail', $withDocument->id)
            ->assertSee('Detalle del contrato')
            ->assertSee('Ver contrato');

        $download = $this->actingAs($user)
            ->get(route('contratos.documento', $withDocument))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertSame(
            Storage::disk('local')->get($withDocument->documento_path),
            $download->streamedContent(),
        );
        $this->assertStringContainsString(
            'contrato_nt_contrato_01_base_20260402.pdf',
            rawurldecode($download->headers->get('content-disposition')),
        );

        $restrictedUser = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $restrictedUser->permissions()->create([
            'module' => 'contratos',
            'action' => 'view',
            'allowed' => false,
        ]);
        $this->actingAs($restrictedUser)
            ->get(route('contratos.documento', $withDocument))
            ->assertForbidden();
    }

    public function test_contract_api_enforces_the_catalog_and_required_registration_date(): void
    {
        Storage::fake('local');
        $user = $this->centralAdmin();
        $worker = Trabajador::factory()->create();

        $this->actingAs($user)->postJson('/api/contratos', [
            'trabajador_id' => $worker->id,
            'tipo' => 'Temporal',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo', 'fecha_registro']);

        $this->postJson('/api/contratos', [
            'trabajador_id' => $worker->id + 100000,
            'tipo' => 'BASE',
            'fecha_registro' => '2026-06-03',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['trabajador_id']);

        $this->assertSame([
            'Obra determinada',
            'Período de prueba',
            'Tiempo determinado',
            'Período de inducción',
            'Anexo de contrato',
            'BASE',
            'Trabajo eventual',
        ], Contrato::TIPOS);

        $response = $this->post('/api/contratos', [
            'trabajador_id' => $worker->id,
            'tipo' => 'BASE',
            'fecha_registro' => '2026-06-03',
            'documento' => UploadedFile::fake()->create('api-contrato.pdf', 6000, 'application/pdf'),
        ])->assertCreated();

        $path = $response->json('documento_path');
        $this->assertIsString($path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_consulta_global_can_view_contract_document_but_cannot_modify_contracts(): void
    {
        Storage::fake('local');
        $documentPath = 'contratos/documentos/consulta.pdf';
        Storage::disk('local')->put($documentPath, '%PDF test');
        $worker = Trabajador::factory()->create();
        $contract = $worker->contratos()->create([
            'tipo' => 'Período de prueba',
            'fecha_registro' => '2026-05-07',
            'documento_path' => $documentPath,
        ]);
        $user = $this->user(Gerencia::CONSULTA_GLOBAL, User::TIPO_CONSULTA);

        $this->assertTrue($user->can('viewAny', Contrato::class));
        $this->assertFalse($user->can('create', Contrato::class));
        $this->assertFalse($user->can('update', $contract));

        Livewire::actingAs($user)->test(ConsultaGlobalExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'contratos')
            ->assertSee('Tipo de contrato')
            ->assertSee('Fecha de registro')
            ->assertSee('07/05/2026')
            ->assertSee('Ver contrato')
            ->assertDontSee('Fecha de inicio')
            ->assertDontSee('Fecha de término')
            ->assertDontSee('Vigencia');

        $this->actingAs($user)
            ->get(route('contratos.documento', $contract))
            ->assertOk();

        $this->actingAs($user)
            ->patchJson("/api/contratos/{$contract->id}", ['tipo' => 'BASE'])
            ->assertForbidden();
        $this->assertSame('Período de prueba', $contract->fresh()->tipo);
    }

    public function test_contract_form_rejects_unsupported_and_oversized_attachments(): void
    {
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();

        Livewire::actingAs($user)->test(NominasInicio::class)
            ->call('openSection', 'contratos')
            ->call('openContractForm')
            ->set('contractForm.trabajador_id', (string) $worker->id)
            ->set('contractForm.tipo', 'BASE')
            ->set('contractForm.fecha_registro', '2026-06-01')
            ->set('contractForm.documento', UploadedFile::fake()->create('archivo.txt', 10, 'text/plain'))
            ->call('saveContract')
            ->assertHasErrors(['contractForm.documento'])
            ->set('contractForm.documento', UploadedFile::fake()->create('grande.pdf', 20481, 'application/pdf'))
            ->call('saveContract')
            ->assertHasErrors(['contractForm.documento']);

        $this->assertDatabaseCount('contratos', 0);
    }

    public function test_contract_form_accepts_a_twenty_megabyte_document(): void
    {
        Storage::fake('local');
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();

        Livewire::actingAs($user)->test(NominasInicio::class)
            ->call('openSection', 'contratos')
            ->call('openContractForm')
            ->set('contractForm.trabajador_id', (string) $worker->id)
            ->set('contractForm.tipo', 'BASE')
            ->set('contractForm.fecha_registro', '2026-06-01')
            ->set('contractForm.documento', UploadedFile::fake()->create('veinte-megabytes.pdf', 20480, 'application/pdf'))
            ->call('saveContract')
            ->assertHasNoErrors();

        $contract = Contrato::query()->sole();
        $this->assertNotNull($contract->documento_path);
        Storage::disk('local')->assertExists($contract->documento_path);
        $this->assertSame(['required', 'file', 'max:20480'], config('livewire.temporary_file_upload.rules'));
    }

    public function test_nominas_individual_expediente_displays_all_contract_cards_in_registration_order(): void
    {
        Storage::fake('local');
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create(['nt' => 'NOM-CARDS-01']);

        foreach (range(1, 12) as $contractNumber) {
            $documentPath = $contractNumber === 1 ? 'contratos/documentos/card.pdf' : null;
            if ($documentPath !== null) {
                Storage::disk('local')->put($documentPath, '%PDF test');
            }

            $worker->contratos()->create([
                'tipo' => 'BASE',
                'fecha_registro' => now()->subDays($contractNumber)->toDateString(),
                'documento_path' => $documentPath,
            ]);
        }

        $component = Livewire::actingAs($user)
            ->test(TrabajadorExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'contratos')
            ->assertSee('Tipo de contrato')
            ->assertSee('Fecha de registro')
            ->assertSee('Sin documento adjunto')
            ->assertSee('Disponible')
            ->assertSee('Descargar PDF')
            ->assertDontSee('Editar');

        $html = $component->html();
        $this->assertSame(12, substr_count($html, 'payroll-worker-contract-'));
        $this->assertSame(1, substr_count($html, 'Descargar PDF'));
        $this->assertLessThan(
            strpos($html, now()->subDays(12)->format('d/m/Y')),
            strpos($html, now()->subDay()->format('d/m/Y')),
        );
        $this->assertStringContainsString('sm:grid-cols-2', $html);
        $this->assertStringNotContainsString('<table', $html);
    }

    public function test_nominas_individual_expediente_shows_empty_contract_message(): void
    {
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $worker = Trabajador::factory()->create();

        Livewire::actingAs($user)
            ->test(TrabajadorExpediente::class, ['trabajador' => $worker])
            ->call('selectSection', 'contratos')
            ->assertSee('No hay contratos registrados')
            ->assertDontSee('Descargar PDF');
    }

    public function test_contract_jpeg_and_png_download_as_single_page_pdfs_without_changing_originals(): void
    {
        Storage::fake('local');
        $worker = Trabajador::factory()->create(['nt' => 'NOM-PDF-01']);
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $pdfs = [];

        foreach (['jpg' => 'grupo-cavi-logo.jpg', 'png' => 'grupo-cavi-logo.png'] as $extension => $sourceName) {
            $path = "contratos/documentos/contrato.{$extension}";
            $original = file_get_contents(public_path($sourceName));
            Storage::disk('local')->put($path, $original);
            $originalHash = hash('sha256', $original);
            $contract = $worker->contratos()->create([
                'tipo' => 'Anexo de contrato',
                'fecha_registro' => '2026-06-01',
                'documento_path' => $path,
            ]);

            $response = $this->actingAs($user)
                ->get(route('contratos.documento', $contract))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $content = $response->streamedContent();
            $this->assertStringStartsWith('%PDF-', $content);
            preg_match_all('/\/Type\s*\/Page\b/', $content, $pages);
            $this->assertCount(1, $pages[0]);
            $this->assertSame($originalHash, hash('sha256', Storage::disk('local')->get($path)));
            $pdfs[$extension] = $content;
        }

        $this->assertNotSame($pdfs['jpg'], $pdfs['png']);
    }

    public function test_contract_document_download_requires_worker_read_authorization(): void
    {
        Storage::fake('local');
        $worker = Trabajador::factory()->create();
        $contract = $worker->contratos()->create([
            'tipo' => 'BASE',
            'fecha_registro' => '2026-06-01',
            'documento_path' => 'contratos/documentos/privado.pdf',
        ]);
        Storage::disk('local')->put($contract->documento_path, '%PDF test');
        $user = $this->user('Nóminas', User::TIPO_ADMINISTRADOR);
        $user->permissions()->create([
            'module' => 'trabajadores',
            'action' => 'view',
            'allowed' => false,
        ]);

        $this->actingAs($user)
            ->get(route('contratos.documento', $contract))
            ->assertForbidden();
    }

    private function user(string $gerencia, string $role): User
    {
        return User::factory()->create([
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => $gerencia])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate(['nombre' => $role])->id,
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
}
