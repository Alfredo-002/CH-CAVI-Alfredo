<?php

namespace Database\Factories;

use App\Models\TipoUsuarioCh;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TipoUsuarioCh>
 */
class TipoUsuarioChFactory extends Factory
{
    protected $model = TipoUsuarioCh::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->jobTitle(),
        ];
    }
}
