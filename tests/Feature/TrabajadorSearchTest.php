<?php

namespace Tests\Feature;

use App\Models\Gerencia;
use App\Models\TipoSangre;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrabajadorSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_unauthorized_users_cannot_list_workers(): void
    {
        $this->getJson('/api/trabajadores')->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->getJson('/api/trabajadores')
            ->assertForbidden();
    }

    public function test_authorized_worker_list_is_paginated_with_lightweight_relations_only(): void
    {
        $this->authorizeWorkerView();
        Trabajador::factory()->count(3)->create();

        $this->getJson('/api/trabajadores?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 2)
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'nt',
                    'nombre',
                    'apellido_paterno',
                    'apellido_materno',
                    'curp',
                    'rfc',
                    'sexo',
                    'lugar_nacimiento',
                    'tipo_sangre',
                ]],
                'links' => [['url', 'label', 'active']],
            ])
            ->assertJsonMissingPath('data.0.domicilio')
            ->assertJsonMissingPath('data.0.contratos')
            ->assertJsonMissingPath('data.0.historial_laboral');

        $firstPageIds = collect($this->getJson('/api/trabajadores?per_page=2')->json('data'))
            ->pluck('id')
            ->all();
        $secondPageIds = collect($this->getJson('/api/trabajadores?per_page=2&page=2')->json('data'))
            ->pluck('id')
            ->all();

        $this->assertNotEmpty(array_diff($firstPageIds, $secondPageIds));
    }

    public function test_search_matches_worker_identifiers_and_name_fields_partially(): void
    {
        $this->authorizeWorkerView();
        $worker = Trabajador::factory()->create([
            'nt' => 'EMP-SEARCH-001',
            'nombre' => 'Ana Maria',
            'apellido_paterno' => 'Fernandez',
            'apellido_materno' => 'Lopez',
            'curp' => 'ABCD900101HCHRRR01',
            'rfc' => 'ABCD900101ABC',
        ]);
        Trabajador::factory()->create([
            'nt' => 'EMP-OTHER-001',
            'nombre' => 'Luis',
            'apellido_paterno' => 'Garcia',
            'curp' => 'EFGH880505HCHRRR02',
        ]);

        foreach (['SEARCH-00', 'Ana Mar', 'Fernan', 'Lope', '900101HCH', '0101ABC'] as $term) {
            $this->getJson('/api/trabajadores?search='.urlencode($term))
                ->assertOk()
                ->assertJsonPath('total', 1)
                ->assertJsonPath('data.0.id', $worker->id);
        }

        $this->getJson('/api/trabajadores?search=NoExiste')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0)
            ->assertJsonPath('current_page', 1);
    }

    public function test_sex_and_catalog_filters_only_return_matching_workers(): void
    {
        $this->authorizeWorkerView();
        $bloodType = TipoSangre::factory()->create();
        $otherBloodType = TipoSangre::factory()->create();

        $matching = Trabajador::factory()->create([
            'nt' => 'EMP-FILTER-001',
            'nombre' => 'Filtro',
            'sexo' => 'mujer',
            'lugar_nacimiento' => 'Sombrerete, Zac.',
            'tipo_sangre_id' => $bloodType->id,
        ]);
        Trabajador::factory()->create([
            'nt' => 'EMP-FILTER-002',
            'nombre' => 'Otro',
            'sexo' => 'hombre',
            'lugar_nacimiento' => 'Chihuahua, Chih.',
            'tipo_sangre_id' => $otherBloodType->id,
        ]);

        $this->getJson('/api/trabajadores?sexo=mujer')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $matching->id);

        $this->getJson("/api/trabajadores?tipo_sangre_id={$bloodType->id}")
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $matching->id);

        $this->getJson('/api/trabajadores?lugar_nacimiento='.urlencode('Sombrerete, Zac.'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_sorting_is_whitelisted_and_direction_is_validated(): void
    {
        $this->authorizeWorkerView();
        $zeta = Trabajador::factory()->create(['nt' => 'EMP-SORT-002', 'nombre' => 'Zeta']);
        $alfa = Trabajador::factory()->create(['nt' => 'EMP-SORT-001', 'nombre' => 'Alfa']);

        $this->getJson('/api/trabajadores?sort=nombre&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $alfa->id)
            ->assertJsonPath('data.1.id', $zeta->id);

        $this->getJson('/api/trabajadores?sort=nt&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $zeta->id)
            ->assertJsonPath('data.1.id', $alfa->id);

        $this->getJson('/api/trabajadores?sort=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');

        $this->getJson('/api/trabajadores?direction=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('direction');
    }

    public function test_page_size_has_a_default_and_a_maximum_of_one_hundred(): void
    {
        $this->authorizeWorkerView();

        Trabajador::factory()->count(16)->create();
        $this->getJson('/api/trabajadores')
            ->assertOk()
            ->assertJsonPath('per_page', 15)
            ->assertJsonCount(15, 'data');

        $this->getJson('/api/trabajadores?per_page=100')
            ->assertOk()
            ->assertJsonPath('per_page', 100);

        $this->getJson('/api/trabajadores?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_invalid_filters_and_page_values_are_rejected(): void
    {
        $this->authorizeWorkerView();

        $this->getJson('/api/trabajadores?sexo=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sexo');

        $this->getJson('/api/trabajadores?tipo_sangre_id=999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tipo_sangre_id');

        $this->getJson('/api/trabajadores?lugar_nacimiento[]=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lugar_nacimiento');

        $this->getJson('/api/trabajadores?page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public function test_search_filters_sort_and_pagination_can_be_combined(): void
    {
        $this->authorizeWorkerView();
        $bloodType = TipoSangre::factory()->create();

        $matchingZ = Trabajador::factory()->create([
            'nt' => 'EMP-COMBO-003',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Zulu',
            'sexo' => 'mujer',
            'lugar_nacimiento' => 'Sombrerete, Zac.',
            'tipo_sangre_id' => $bloodType->id,
        ]);
        $matchingA = Trabajador::factory()->create([
            'nt' => 'EMP-COMBO-001',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Alfa',
            'sexo' => 'mujer',
            'lugar_nacimiento' => 'Sombrerete, Zac.',
            'tipo_sangre_id' => $bloodType->id,
        ]);
        Trabajador::factory()->create([
            'nt' => 'EMP-COMBO-002',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Medio',
            'sexo' => 'hombre',
            'lugar_nacimiento' => 'Sombrerete, Zac.',
            'tipo_sangre_id' => $bloodType->id,
        ]);
        Trabajador::factory()->create([
            'nt' => 'EMP-OTHER-004',
            'nombre' => 'No coincide',
        ]);

        $this->getJson('/api/trabajadores?search=Ana&sexo=mujer&tipo_sangre_id='.$bloodType->id.'&lugar_nacimiento='.urlencode('Sombrerete, Zac.').'&sort=apellido_paterno&direction=asc&page=2&per_page=1')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.id', $matchingZ->id);

        $this->assertNotSame($matchingA->id, $matchingZ->id);
    }

    private function authorizeWorkerView(): void
    {
        $user = User::factory()->create([
            'gerencia_id' => Gerencia::query()->firstOrCreate(['nombre' => 'Sistemas'])->id,
            'tipo_usuario_id' => TipoUsuarioCh::query()->firstOrCreate([
                'nombre' => User::TIPO_CONSULTA,
            ])->id,
        ]);

        $this->actingAs($user);
    }
}
