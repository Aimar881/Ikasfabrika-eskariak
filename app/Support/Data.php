<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Datak euskaraz, maketako formatu laburrean ("abe. 17", "abe. 17, 10:15"). */
final class Data
{
    private const HILABETEAK = ['urt.', 'ots.', 'mar.', 'api.', 'mai.', 'eka.', 'uzt.', 'abu.', 'ira.', 'urr.', 'aza.', 'abe.'];

    public static function laburra(CarbonInterface $d): string
    {
        return self::HILABETEAK[$d->month - 1].' '.$d->day;
    }

    public static function urtearekin(CarbonInterface $d): string
    {
        return $d->year.'ko '.self::laburra($d);
    }

    public static function ordua(CarbonInterface $d): string
    {
        $d = $d->copy()->setTimezone(config('app.timezone'));

        return self::laburra($d).', '.$d->format('H:i');
    }

    /** "Gaur", "Bihar", "Atzo", "5 egun barru", "Duela 3 egun". */
    public static function erlatiboa(CarbonInterface $d): string
    {
        $n = (int) today()->diffInDays($d->copy()->startOfDay(), false);

        return match (true) {
            $n === 0 => 'Gaur',
            $n === 1 => 'Bihar',
            $n === -1 => 'Atzo',
            $n > 1 => "{$n} egun barru",
            default => 'Duela '.(-$n).' egun',
        };
    }
}
