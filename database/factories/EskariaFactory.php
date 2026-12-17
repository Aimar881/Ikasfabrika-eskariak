<?php

namespace Database\Factories;

use App\Enums\Egoera;
use App\Enums\Lehentasuna;
use App\Models\Eskaria;
use App\Models\Saila;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Proba-eskariak (testetarako). Izenburuak "[PROBA]" aurrizkia du.
 *
 * @extends Factory<Eskaria>
 */
class EskariaFactory extends Factory
{
    protected $model = Eskaria::class;

    public function definition(): array
    {
        $hasiera = today()->addDays(fake()->numberBetween(-10, 10));

        return [
            'izenburua' => '[PROBA] '.fake()->sentence(4),
            'deskribapena' => 'Proba-eskaria, ez da benetakoa. '.fake()->paragraph(),
            'sortzailea_id' => User::factory(),
            'eskatzaile_saila_id' => fn (array $a) => User::find($a['sortzailea_id'])->saila_id,
            'arduradun_saila_id' => Saila::factory(),
            'egoera' => Egoera::Zain,
            'lehentasuna' => fake()->randomElement(Lehentasuna::cases()),
            'hasiera_data' => $hasiera->toDateString(),
            'muga_data' => $hasiera->copy()->addDays(fake()->numberBetween(1, 20))->toDateString(),
        ];
    }

    public function eskatzailea(User $user): static
    {
        return $this->state(fn () => [
            'sortzailea_id' => $user->id,
            'eskatzaile_saila_id' => $user->saila_id,
        ]);
    }

    public function arduraduna(Saila $saila): static
    {
        return $this->state(fn () => ['arduradun_saila_id' => $saila->id]);
    }

    public function egoeran(Egoera $egoera): static
    {
        return $this->state(fn () => [
            'egoera' => $egoera,
            'aurrerapena' => $egoera === Egoera::Amaituta ? 100 : 0,
        ]);
    }
}
