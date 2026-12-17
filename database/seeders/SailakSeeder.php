<?php

namespace Database\Seeders;

use App\Models\Saila;
use Illuminate\Database\Seeder;

/**
 * Proiektuko benetako sailak (moduluak). Datu-base berri batean behin exekutatzen da;
 * hainbat aldiz exekutatzea segurua da (updateOrCreate).
 */
class SailakSeeder extends Seeder
{
    public const SAILAK = [
        'MK' => 'Mekatronika',
        'RB' => 'Robotika',
        'DS' => 'Diseinua',
        'MN' => 'Mekanika',
        'IN' => 'Informatika',
    ];

    public function run(): void
    {
        foreach (self::SAILAK as $kodea => $izena) {
            Saila::updateOrCreate(['kodea' => $kodea], ['izena' => $izena]);
        }
    }
}
