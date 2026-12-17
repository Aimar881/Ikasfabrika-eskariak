<?php

namespace App\Enums;

/**
 * Eskari baten egoerak eta haien arteko trantsizio baimenduak.
 *
 * Arduradun sailak: zain → hasita → amaituta, hasita ⇄ blokeatuta, amaituta → hasita (berrireki).
 * Eskatzaile sailak: zain → ezeztatuta (lana hasi aurretik bakarrik).
 */
enum Egoera: string
{
    case Zain = 'zain';
    case Hasita = 'hasita';
    case Blokeatuta = 'blokeatuta';
    case Amaituta = 'amaituta';
    case Ezeztatuta = 'ezeztatuta';

    public function izena(): string
    {
        return match ($this) {
            self::Zain => 'Zain',
            self::Hasita => 'Hasita',
            self::Blokeatuta => 'Blokeatuta',
            self::Amaituta => 'Amaituta',
            self::Ezeztatuta => 'Ezeztatuta',
        };
    }

    /** CSS klasea (maketako koloreak). */
    public function klasea(): string
    {
        return match ($this) {
            self::Zain, self::Ezeztatuta => 'none',
            self::Hasita => 'acc',
            self::Blokeatuta => 'bad',
            self::Amaituta => 'ok',
        };
    }

    public function irekita(): bool
    {
        return ! in_array($this, [self::Amaituta, self::Ezeztatuta], true);
    }

    /**
     * Arduradun sailak egin ditzakeen trantsizioak.
     *
     * @return list<self>
     */
    public function arduradunarenTrantsizioak(): array
    {
        return match ($this) {
            self::Zain => [self::Hasita],
            self::Hasita => [self::Amaituta, self::Blokeatuta],
            self::Blokeatuta => [self::Hasita],
            self::Amaituta => [self::Hasita],
            self::Ezeztatuta => [],
        };
    }

    /** Egoera berri honetara pasatzean oharra derrigorrezkoa den. */
    public function oharraBehar(): bool
    {
        return $this === self::Blokeatuta;
    }

    /** Ekintza-botoiaren testua egoera honetara pasatzeko. */
    public function ekintza(self $nondik): string
    {
        return match (true) {
            $this === self::Hasita && $nondik === self::Zain => 'Hasi lana',
            $this === self::Hasita && $nondik === self::Blokeatuta => 'Berriro hasi',
            $this === self::Hasita && $nondik === self::Amaituta => 'Berrireki',
            $this === self::Amaituta => 'Amaitu',
            $this === self::Blokeatuta => 'Blokeatu',
            $this === self::Ezeztatuta => 'Ezeztatu eskaria',
            default => $this->izena(),
        };
    }

    /** @return list<self> */
    public static function irekiak(): array
    {
        return array_values(array_filter(self::cases(), fn (self $e) => $e->irekita()));
    }
}
