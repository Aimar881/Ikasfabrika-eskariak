<?php

namespace Tests;

use App\Models\Saila;
use App\Models\User;
use Database\Seeders\SailakSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Benetako sailak sortu eta kodearen arabera itzuli. */
    protected function saila(string $kodea): Saila
    {
        if (! Saila::where('kodea', $kodea)->exists()) {
            $this->seed(SailakSeeder::class);
        }

        return Saila::where('kodea', $kodea)->firstOrFail();
    }

    protected function kidea(string $kodea): User
    {
        return User::factory()->sailean($this->saila($kodea))->create();
    }
}
