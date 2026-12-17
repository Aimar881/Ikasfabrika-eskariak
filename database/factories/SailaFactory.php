<?php

namespace Database\Factories;

use App\Models\Saila;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Saila> */
class SailaFactory extends Factory
{
    protected $model = Saila::class;

    public function definition(): array
    {
        return [
            'kodea' => strtoupper(fake()->unique()->lexify('??')),
            'izena' => 'PROBA '.fake()->unique()->word(),
        ];
    }
}
