<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Ekoizpenean ere exekuta daiteke: benetako datuak bakarrik (sailak).
     * Erabiltzaileak `php artisan eskariak:erabiltzailea` komandoarekin sortzen dira.
     * Proba-datuak nahi badira (garapenean soilik): `php artisan db:seed --class=ProbaDatuakSeeder`.
     */
    public function run(): void
    {
        $this->call(SailakSeeder::class);
    }
}
