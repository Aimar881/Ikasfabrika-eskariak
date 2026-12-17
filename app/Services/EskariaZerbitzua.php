<?php

namespace App\Services;

use App\Enums\Egoera;
use App\Enums\JardueraMota;
use App\Models\Eranskina;
use App\Models\Eskaria;
use App\Models\Jarduera;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Eskarien negozio-logika: kontroladoreak meheak dira eta hemen dago egoera-makina,
 * jarduera-historia eta fitxategien kudeaketa, transakzio barruan.
 */
class EskariaZerbitzua
{
    public const DISKOA = 'local';

    /** Fitxategi hauek gorde dira transakzio honetan (huts eginez gero ezabatzeko). */
    private array $gordetakoak = [];

    /**
     * @param  array<string, mixed>  $datuak
     * @param  list<UploadedFile>  $fitxategiak
     * @param  list<int>  $aurrekoak
     */
    public function sortu(User $user, array $datuak, array $fitxategiak = [], array $aurrekoak = []): Eskaria
    {
        return $this->transakzioan(function () use ($user, $datuak, $fitxategiak, $aurrekoak) {
            $eskaria = new Eskaria($datuak);
            $eskaria->eskatzaile_saila_id = $user->saila_id;
            $eskaria->sortzailea_id = $user->id;
            $eskaria->egoera = Egoera::Zain;
            $eskaria->aurrerapena = 0;
            $eskaria->save();

            $eskaria->aurrekoak()->sync($aurrekoak);
            $eskaria->jarduerak()->create(['user_id' => $user->id, 'mota' => JardueraMota::Sortu]);
            $this->gordeEranskinak($eskaria, $user, $fitxategiak);

            return $eskaria;
        });
    }

    /**
     * @param  array<string, mixed>  $datuak
     * @param  list<int>  $aurrekoak
     */
    public function eguneratu(Eskaria $eskaria, User $user, array $datuak, array $aurrekoak = []): Eskaria
    {
        return DB::transaction(function () use ($eskaria, $user, $datuak, $aurrekoak) {
            $eskaria->fill($datuak)->save();
            $eskaria->aurrekoak()->sync($aurrekoak);
            $eskaria->jarduerak()->create(['user_id' => $user->id, 'mota' => JardueraMota::Aldatu]);

            return $eskaria;
        });
    }

    public function aldatuEgoera(Eskaria $eskaria, User $user, Egoera $berria, ?string $oharra = null): Eskaria
    {
        return DB::transaction(function () use ($eskaria, $user, $berria, $oharra) {
            $aurrekoa = $eskaria->egoera;
            $eskaria->egoera = $berria;

            if ($berria === Egoera::Amaituta) {
                $eskaria->aurrerapena = 100;
            }
            $eskaria->itxiera_data = $berria->irekita() ? null : now();
            $eskaria->save();

            $eskaria->jarduerak()->create([
                'user_id' => $user->id,
                'mota' => JardueraMota::Egoera,
                'egoera_aurrekoa' => $aurrekoa,
                'egoera_berria' => $berria,
                'testua' => filled($oharra) ? $oharra : null,
            ]);

            return $eskaria;
        });
    }

    /** Aurrerapena aldatu. Zain dagoen eskari batean, lana hasitzat jotzen da. */
    public function aldatuAurrerapena(Eskaria $eskaria, User $user, int $aurrerapena): Eskaria
    {
        return DB::transaction(function () use ($eskaria, $user, $aurrerapena) {
            if ($aurrerapena > 0 && $eskaria->egoera === Egoera::Zain) {
                $this->aldatuEgoera($eskaria, $user, Egoera::Hasita);
            }

            $eskaria->aurrerapena = $aurrerapena;
            $eskaria->save();

            $eskaria->jarduerak()->create([
                'user_id' => $user->id,
                'mota' => JardueraMota::Aurrerapena,
                'aurrerapena' => $aurrerapena,
            ]);

            return $eskaria;
        });
    }

    /** @param list<UploadedFile> $fitxategiak */
    public function gehituOharra(Eskaria $eskaria, User $user, ?string $testua, array $fitxategiak = []): Jarduera
    {
        return $this->transakzioan(function () use ($eskaria, $user, $testua, $fitxategiak) {
            $jarduera = $eskaria->jarduerak()->create([
                'user_id' => $user->id,
                'mota' => JardueraMota::Oharra,
                'testua' => filled($testua) ? $testua : null,
            ]);
            $this->gordeEranskinak($eskaria, $user, $fitxategiak, $jarduera);
            $eskaria->touch();

            return $jarduera;
        });
    }

    /** @param list<UploadedFile> $fitxategiak */
    private function gordeEranskinak(Eskaria $eskaria, User $user, array $fitxategiak, ?Jarduera $jarduera = null): void
    {
        foreach ($fitxategiak as $fitxategia) {
            // Izen ausazkoa (hashName): jatorrizko izena datu-basean bakarrik gordetzen da.
            $bidea = $fitxategia->store('eskariak/'.$eskaria->id, self::DISKOA);
            if ($bidea === false) {
                throw new \RuntimeException('Ezin izan da fitxategia gorde.');
            }
            $this->gordetakoak[] = $bidea;

            Eranskina::create([
                'eskaria_id' => $eskaria->id,
                'jarduera_id' => $jarduera?->id,
                'user_id' => $user->id,
                'jatorrizko_izena' => $this->izenGarbia($fitxategia->getClientOriginalName()),
                'bidea' => $bidea,
                // Edukitik detektatutako mota (ez bezeroak bidalitakoa).
                'mime' => $fitxategia->getMimeType() ?: 'application/octet-stream',
                'tamaina' => $fitxategia->getSize(),
            ]);
        }
    }

    private function izenGarbia(string $izena): string
    {
        $izena = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '_', $izena) ?? 'fitxategia';

        return mb_substr(trim($izena), 0, 200) ?: 'fitxategia';
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function transakzioan(callable $callback): mixed
    {
        $this->gordetakoak = [];

        try {
            return DB::transaction($callback);
        } catch (Throwable $e) {
            Storage::disk(self::DISKOA)->delete($this->gordetakoak);
            throw $e;
        }
    }
}
