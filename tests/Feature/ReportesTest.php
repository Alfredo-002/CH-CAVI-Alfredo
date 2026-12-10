<?php

namespace Tests\Feature;

use App\Livewire\Admin\Usuarios as AdminUsuarios;
use App\Livewire\Laboratorio\Inicio as LaboratorioInicio;
use App\Livewire\Nominas\Inicio as NominasInicio;
use App\Livewire\Psicologia\Inicio as PsicologiaInicio;
use App\Livewire\Reclutamiento\Inicio as ReclutamientoInicio;
use App\Livewire\Reportes\Generador;
use App\Livewire\Seguridad\Inicio as SeguridadInicio;
use App\Livewire\Sistemas\Inicio as SistemasInicio;
use App\Livewire\Vacaciones\Inicio as VacacionesInicio;
use App\Models\Gerencia;
use App\Models\TipoUsuarioCh;
use App\Models\User;
use App\Support\Reportes\ReportesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reportes_are_available_in_each_authorized_management_panel(): void
    {
        $this->seed();
        $cases = [
            ['Admin', AdminUsuarios::class],
            ['Reclutamiento', ReclutamientoInicio::class],
            ['Seguridad', SeguridadInicio::class],
            ['Sistemas', SistemasInicio::class],
            ['Psicología', PsicologiaInicio::class],
            ['Nóminas', NominasInicio::class],
            ['Laboratorio', LaboratorioInicio::class],
            ['CH/Vacaciones', VacacionesInicio::class],
        ];

        foreach ($cases as [$gerencia, $component]) {
            $user = $gerencia === 'Admin'
                ? $this->centralAdmin()
                : $this->userInGerencia($gerencia);

            $this->assertNotEmpty(
                app(ReportesService::class)->availableReports($user),
                "No hay reportes disponibles para {$gerencia}."
            );

            Livewire::actingAs($user)->test($component)
                ->call('openSection', 'reportes')
                ->assertSee('Descargar PDF');
        }
    }

    public function test_filtered_preview_and_pdf_use_the_same_real_records_without_writing_data(): void
    {
        $this->seed();
        $admin = $this->centralAdmin();
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas']);
        $role = TipoUsuarioCh::query()->where('nombre', User::TIPO_CONSULTA)->firstOrFail();
        $includedUser = User::factory()->create([
            'name' => 'Usuario dentro del periodo',
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
            'created_at' => today()->setTime(12, 0),
            'updated_at' => today()->setTime(12, 0),
        ]);
        User::factory()->create([
            'name' => 'Usuario fuera del periodo',
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
            'created_at' => today()->addDays(2)->setTime(12, 0),
            'updated_at' => today()->addDays(2)->setTime(12, 0),
        ]);

        $filters = [
            'dateFrom' => today()->toDateString(),
            'dateTo' => today()->toDateString(),
            'filterId' => '',
        ];
        $reports = app(ReportesService::class);
        $preview = $reports->preview($admin, 'admin.usuarios', $filters);
        $built = $reports->build($admin, 'admin.usuarios', $filters);

        $this->assertSame($built['rows'], $preview['rows']);
        $this->assertStringContainsString(
            'Usuario dentro del periodo',
            implode(' ', array_merge(...$preview['rows']))
        );
        $this->assertStringNotContainsString(
            'Usuario fuera del periodo',
            implode(' ', array_merge(...$preview['rows']))
        );
        $this->assertSame('Admin', $built['gerencia']);
        $this->assertNotEmpty($built['generated_at']);

        $userCount = User::query()->count();

        Livewire::actingAs($admin)->test(Generador::class)
            ->set('dateFrom', $filters['dateFrom'])
            ->set('dateTo', $filters['dateTo'])
            ->call('downloadPdf')
            ->assertFileDownloaded();

        $this->assertSame($userCount, User::query()->count());
        $this->assertDatabaseHas('users', ['id' => $includedUser->id]);
    }

    public function test_users_cannot_build_reports_for_another_management_and_payroll_omits_salary(): void
    {
        $this->seed();
        $systemsUser = $this->userInGerencia('Sistemas');
        $reports = app(ReportesService::class);

        $this->assertArrayNotHasKey('admin.usuarios', $reports->availableReports($systemsUser));
        try {
            $reports->build($systemsUser, 'admin.usuarios', []);
            $this->fail('A user from another management must not build the report.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $payrollUser = $this->userInGerencia('Nóminas');
        $definition = $reports->reportDefinition($payrollUser, 'nominas.trabajadores-activos');

        $this->assertNotContains('Salario base', $definition['columns']);
        $this->assertNotContains('Salario diario', $definition['columns']);
    }

    private function centralAdmin(): User
    {
        return $this->userInGerencia('Admin', User::EMAIL_ADMIN_CENTRAL);
    }

    private function userInGerencia(string $gerenciaName, ?string $email = null): User
    {
        $gerencia = Gerencia::query()->firstOrCreate(['nombre' => $gerenciaName]);
        $role = TipoUsuarioCh::query()->firstOrCreate([
            'nombre' => User::TIPO_ADMINISTRADOR,
        ]);

        return User::factory()->create([
            'usuario' => 'report-'.strtolower(substr(sha1($gerenciaName), 0, 10)),
            'email' => $email ?? 'report-'.strtolower(substr(sha1($gerenciaName), 0, 10)).'@example.test',
            'gerencia_id' => $gerencia->id,
            'tipo_usuario_id' => $role->id,
        ]);
    }
}
