<?php

namespace Database\Seeders;

use App\Enums\Rola;
use App\Models\Eskaria;
use App\Models\Saila;
use App\Models\User;
use App\Services\EskariaZerbitzua;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * ⚠ PROBA-DATUAK — GARAPENERAKO BAKARRIK.
 *
 * Ez dira benetako erabiltzaileak ezta benetako eskariak ere. Izen guztiek "PROBA" daramate
 * argi bereizteko, eta ekoizpen-ingurunean exekutatzeari uko egiten dio.
 * Saio-hasiera: <saila>@proba.test / proba-pasahitza-1 (adib. mekatronika@proba.test)
 */
class ProbaDatuakSeeder extends Seeder
{
    public const PASAHITZA = 'proba-pasahitza-1';

    public function run(EskariaZerbitzua $zerbitzua): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ProbaDatuakSeeder ezin da ekoizpenean exekutatu.');
        }

        $this->call(SailakSeeder::class);

        User::updateOrCreate(['email' => 'admin@proba.test'], [
            'name' => 'PROBA Administratzailea', 'password' => self::PASAHITZA,
            'rola' => Rola::Administratzailea, 'saila_id' => null, 'aktibo' => true,
        ]);

        $erabiltzaileak = Saila::orderBy('id')->get()->mapWithKeys(fn (Saila $s) => [
            $s->id => User::updateOrCreate(['email' => mb_strtolower($s->izena).'@proba.test'], [
                'name' => "PROBA {$s->izena}", 'password' => self::PASAHITZA,
                'rola' => Rola::Kidea, 'saila_id' => $s->id, 'aktibo' => true,
            ]),
        ]);

        if (Eskaria::where('izenburua', 'like', '[PROBA]%')->exists()) {
            return;
        }

        $ids = $erabiltzaileak->keys()->values();
        foreach ($ids as $i => $nork) {
            $nori = $ids[($i + 1) % $ids->count()];
            $zerbitzua->sortu($erabiltzaileak[$nork], [
                'izenburua' => '[PROBA] Proba-eskaria '.($i + 1),
                'deskribapena' => 'Proba-eskaria, ez da benetakoa. Garapenean interfazea probatzeko bakarrik.',
                'arduradun_saila_id' => $nori,
                'lehentasuna' => ($i % 4) + 1,
                'hasiera_data' => today()->addDays($i * 2 - 4)->toDateString(),
                'muga_data' => today()->addDays($i * 2 + 6)->toDateString(),
            ]);
        }
    }
}
