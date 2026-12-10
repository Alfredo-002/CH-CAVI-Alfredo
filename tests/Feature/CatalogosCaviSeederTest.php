<?php

namespace Tests\Feature;

use App\Http\Requests\StoreDepartamentoRequest;
use App\Http\Requests\StoreGerenciaRequest;
use App\Http\Requests\StoreObraRequest;
use App\Http\Requests\StorePuestoRequest;
use App\Http\Requests\UpdateDepartamentoRequest;
use App\Http\Requests\UpdateGerenciaRequest;
use App\Http\Requests\UpdateObraRequest;
use App\Http\Requests\UpdatePuestoRequest;
use App\Models\Departamento;
use App\Models\Gerencia;
use App\Models\GerenciaTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Trabajador;
use App\Models\User;
use Database\Seeders\CatalogosCaviSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CatalogosCaviSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_files_and_original_backups_preserve_all_source_entries(): void
    {
        $expected = [
            'puestos.txt' => [
                'count' => 326,
                'sha256' => '74fe3120aad1029327f0acd50e8b8718b8645206cfb2565d3045eafa77039574',
            ],
            'obras.txt' => [
                'count' => 76,
                'sha256' => '7099177b071cc5ccc5361ddb0eaa749c97c6992cc9d156ee207a228813378822',
            ],
            'departamentos.txt' => [
                'count' => 49,
                'sha256' => '611d440c2fe5e81b4f38aebf27f5ab4cb989c4f0b3c10d4def1ef4483671dbbb',
            ],
            'gerencias.txt' => [
                'count' => 15,
                'sha256' => '58b2c203c51391fa4ac05e4d82e6fa83b901e3f5e7600d38282070de5dd7f911',
            ],
        ];

        foreach ($expected as $file => $metadata) {
            $catalogEntries = file(database_path("data/cavi/{$file}"), FILE_IGNORE_NEW_LINES);
            $originalPath = database_path("data/cavi/originales/{$file}");

            $this->assertCount($metadata['count'], $catalogEntries, $file);
            $this->assertFileExists($originalPath);
            $this->assertSame($metadata['sha256'], hash_file('sha256', $originalPath));
        }

        $positions = file(database_path('data/cavi/puestos.txt'), FILE_IGNORE_NEW_LINES);
        $this->assertSame(18, count($positions) - count(array_unique($positions)));
        $this->assertSame(
            file_get_contents(database_path('data/cavi/originales/puestos.txt')),
            file_get_contents(database_path('data/cavi/puestos.txt')),
        );

        foreach (['obras.txt', 'departamentos.txt', 'gerencias.txt'] as $file) {
            $entries = file(database_path("data/cavi/{$file}"), FILE_IGNORE_NEW_LINES);
            $this->assertCount(count(array_unique($entries)), $entries, $file);
        }
    }

    public function test_cavi_import_preserves_duplicates_existing_ids_and_relations_and_is_idempotent(): void
    {
        $existing = [
            'puesto' => Puesto::query()->create(['nombre' => 'Puesto existente']),
            'obra' => Obra::query()->create(['nombre' => 'Obra existente']),
            'departamento' => Departamento::query()->create(['nombre' => 'Departamento existente']),
            'gerencia' => Gerencia::query()->create(['nombre' => 'Seguridad']),
        ];
        $existingUser = User::factory()->create(['gerencia_id' => $existing['gerencia']->id]);
        $worker = Trabajador::factory()->create();
        $history = $worker->historialLaboral()->create([
            'gerencia_id' => $existing['gerencia']->id,
            'departamento_id' => $existing['departamento']->id,
            'obra_id' => $existing['obra']->id,
            'puesto_id' => $existing['puesto']->id,
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => null,
            'salario_base' => '18000',
            'salario_diario' => '600',
            'registro_patronal' => 'REG-CAVI-TEST',
            'activo' => true,
        ]);
        $originalCounts = [
            'puestos' => Puesto::query()->count(),
            'obras' => Obra::query()->count(),
            'departamentos' => Departamento::query()->count(),
            'gerencias' => Gerencia::query()->count(),
            'gerencia_trabajadores' => GerenciaTrabajador::query()->count(),
            'trabajadores' => Trabajador::query()->count(),
            'historiales' => DB::table('historial_trabajadores')->count(),
        ];

        $this->seed(CatalogosCaviSeeder::class);

        $this->assertSame($existing['puesto']->id, $existing['puesto']->fresh()->id);
        $this->assertSame($existing['obra']->id, $existing['obra']->fresh()->id);
        $this->assertSame($existing['departamento']->id, $existing['departamento']->fresh()->id);
        $this->assertSame($existing['gerencia']->id, $existing['gerencia']->fresh()->id);
        $this->assertSame(1, Puesto::query()->where('nombre', 'Puesto existente')->count());
        $this->assertSame(1, Obra::query()->where('nombre', 'Obra existente')->count());
        $this->assertSame(1, Departamento::query()->where('nombre', 'Departamento existente')->count());
        $this->assertSame(1, Gerencia::query()->where('nombre', 'Seguridad')->count());
        $this->assertSame(2, Puesto::query()->where('nombre', 'Auxiliar de Paramédico')->count());
        $this->assertSame($existing['gerencia']->id, $existingUser->fresh()->gerencia_id);
        $this->assertSame($existing['puesto']->id, $history->fresh()->puesto_id);
        $this->assertSame($existing['obra']->id, $history->fresh()->obra_id);
        $this->assertSame($existing['departamento']->id, $history->fresh()->departamento_id);
        $this->assertSame($existing['gerencia']->id, $history->fresh()->gerencia_id);
        $this->assertNull($history->fresh()->gerencia_trabajador_id);
        $this->assertSame($originalCounts['trabajadores'], Trabajador::query()->count());
        $this->assertSame($originalCounts['historiales'], DB::table('historial_trabajadores')->count());

        $expectedCounts = [
            'puestos' => $originalCounts['puestos'] + 326,
            'obras' => $originalCounts['obras'] + 76,
            'departamentos' => $originalCounts['departamentos'] + 49,
            'gerencias' => $originalCounts['gerencias'],
            'gerencia_trabajadores' => $originalCounts['gerencia_trabajadores'] + 15,
        ];
        $this->assertSame($expectedCounts['puestos'], Puesto::query()->count());
        $this->assertSame($expectedCounts['obras'], Obra::query()->count());
        $this->assertSame($expectedCounts['departamentos'], Departamento::query()->count());
        $this->assertSame($expectedCounts['gerencias'], Gerencia::query()->count());
        $this->assertSame($expectedCounts['gerencia_trabajadores'], GerenciaTrabajador::query()->count());
        $this->assertSame(
            file(database_path('data/cavi/gerencias.txt'), FILE_IGNORE_NEW_LINES),
            GerenciaTrabajador::query()->orderBy('id')->pluck('nombre')->all(),
        );
        $this->assertSame(466, DB::table('cavi_catalog_imports')->count());

        foreach (['puestos', 'obras', 'departamentos'] as $catalog) {
            $entries = file(database_path("data/cavi/{$catalog}.txt"), FILE_IGNORE_NEW_LINES);
            foreach ($entries as $entry) {
                if (mb_strlen($entry) > 50) {
                    $this->assertSame(
                        count(array_filter($entries, fn (string $candidate): bool => $candidate === $entry)),
                        DB::table($catalog)->where('nombre', $entry)->count(),
                    );
                }
            }
        }

        $this->seed(CatalogosCaviSeeder::class);

        $this->assertSame($expectedCounts['puestos'], Puesto::query()->count());
        $this->assertSame($expectedCounts['obras'], Obra::query()->count());
        $this->assertSame($expectedCounts['departamentos'], Departamento::query()->count());
        $this->assertSame($expectedCounts['gerencias'], Gerencia::query()->count());
        $this->assertSame($expectedCounts['gerencia_trabajadores'], GerenciaTrabajador::query()->count());
        $this->assertSame(466, DB::table('cavi_catalog_imports')->count());
    }

    public function test_catalog_columns_are_255_characters_without_unique_name_indexes(): void
    {
        foreach (['puestos', 'obras', 'departamentos', 'gerencias'] as $table) {
            $nameColumn = collect(Schema::getColumns($table))->firstWhere('name', 'nombre');

            $this->assertNotNull($nameColumn);
            if (DB::connection()->getDriverName() !== 'sqlite') {
                $this->assertStringContainsString('255', $nameColumn['type']);
            }
            $this->assertFalse(
                collect(Schema::getIndexes($table))
                    ->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['nombre']),
            );
        }

        $longName = str_repeat('N', 255);
        DB::table('puestos')->insert([
            'nombre' => $longName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->assertSame(
            $longName,
            DB::table('puestos')->where('nombre', $longName)->value('nombre'),
        );
    }

    public function test_catalog_requests_accept_names_up_to_255_characters(): void
    {
        $requestClasses = [
            StoreDepartamentoRequest::class,
            StoreGerenciaRequest::class,
            StoreObraRequest::class,
            StorePuestoRequest::class,
            UpdateDepartamentoRequest::class,
            UpdateGerenciaRequest::class,
            UpdateObraRequest::class,
            UpdatePuestoRequest::class,
        ];

        foreach ($requestClasses as $requestClass) {
            $rules = (new $requestClass)->rules();

            $this->assertTrue(
                Validator::make(['nombre' => str_repeat('N', 255)], $rules)->passes(),
                $requestClass,
            );
            $this->assertFalse(
                Validator::make(['nombre' => str_repeat('N', 256)], $rules)->passes(),
                $requestClass,
            );
        }
    }
}
