<?php

namespace App\Services;

use App\Enums\Egoera;
use App\Models\Eskaria;
use App\Models\Estazioa;
use App\Models\Saila;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Gantt diagramaren kalkuluak: denbora-leihoa, barren posizioak (%) eta taldekatzea.
 * Zerbitzarian kalkulatzen da, JavaScript-ik gabe ere funtziona dezan.
 */
class Gantt
{
    public const ASTEAK = [4, 6, 10];

    public readonly Carbon $hasiera;

    public readonly Carbon $amaiera;

    public readonly int $egunak;

    public function __construct(public readonly int $asteak, ?Carbon $noiztik = null)
    {
        // Lehenetsia: duela bi asteko astelehena (maketan bezala).
        $this->hasiera = ($noiztik ?? today()->subWeeks(2))->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $this->egunak = $asteak * 7;
        $this->amaiera = $this->hasiera->copy()->addDays($this->egunak - 1);
    }

    /** Data baten posizioa leihoan (%). */
    public function x(Carbon $data): float
    {
        return $this->hasiera->diffInDays($data->copy()->startOfDay(), false) / $this->egunak * 100;
    }

    /** @return array{left: float, width: float}|null Barra (amaiera-eguna barne), leihotik kanpo badago null. */
    public function barra(Eskaria $e): ?array
    {
        $ezk = max(0.0, $this->x($e->hasiera_data));
        $esk = min(100.0, $this->x($e->muga_data->copy()->addDay()));

        return $esk <= 0 || $ezk >= 100 ? null : ['left' => round($ezk, 3), 'width' => round(max($esk - $ezk, 0.8), 3)];
    }

    public function gaurX(): ?float
    {
        $x = $this->x(today()) + 100 / $this->egunak / 2;

        return $x >= 0 && $x <= 100 ? round($x, 3) : null;
    }

    /** @return list<array{x: float, testua: Carbon}> */
    public function asteMarkak(): array
    {
        return array_map(fn (int $i) => [
            'x' => round($i / $this->asteak * 100, 3),
            'testua' => $this->hasiera->copy()->addWeeks($i),
        ], range(0, $this->asteak - 1));
    }

    /**
     * Leihoarekin gainjartzen diren eskariak, taldeka.
     *
     * @return Collection<int, array{izena: string, kodea: ?string, eskariak: Collection<int, Eskaria>}>
     */
    public function taldeak(string $taldekatzea): Collection
    {
        $eskariak = Eskaria::query()
            ->where('egoera', '!=', Egoera::Ezeztatuta)
            ->whereDate('hasiera_data', '<=', $this->amaiera)
            ->whereDate('muga_data', '>=', $this->hasiera)
            ->with(['arduradunSaila', 'eskatzaileSaila', 'estazioa', 'aurrekoak:id'])
            ->orderBy('hasiera_data')
            ->get();

        if ($taldekatzea === 'estazioa') {
            $taldeak = Estazioa::ordenatuta()->get()->map(fn (Estazioa $s) => [
                'izena' => $s->izena, 'kodea' => null,
                'eskariak' => $eskariak->where('estazioa_id', $s->id)->values(),
            ]);
            $taldeak->push(['izena' => 'Estaziorik gabe', 'kodea' => null,
                'eskariak' => $eskariak->whereNull('estazioa_id')->values()]);

            return $taldeak;
        }

        return Saila::orderBy('izena')->get()->map(fn (Saila $s) => [
            'izena' => $s->izena, 'kodea' => $s->kodea,
            'eskariak' => $eskariak->where('arduradun_saila_id', $s->id)->values(),
        ]);
    }
}
