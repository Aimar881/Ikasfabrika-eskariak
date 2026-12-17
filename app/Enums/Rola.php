<?php

namespace App\Enums;

enum Rola: string
{
    /** Sail bateko kidea: eskariak sortu eta bere sailarenak kudeatu. */
    case Kidea = 'kidea';

    /** Administratzailea: erabiltzaileak eta estazioak kudeatu. */
    case Administratzailea = 'admin';

    public function izena(): string
    {
        return match ($this) {
            self::Kidea => 'Kidea',
            self::Administratzailea => 'Administratzailea',
        };
    }
}
