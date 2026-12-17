<?php

namespace App\Enums;

enum Lehentasuna: int
{
    case Baxua = 1;
    case Normala = 2;
    case Altua = 3;
    case Premiazkoa = 4;

    public function izena(): string
    {
        return match ($this) {
            self::Baxua => 'Baxua',
            self::Normala => 'Normala',
            self::Altua => 'Altua',
            self::Premiazkoa => 'Premiazkoa',
        };
    }
}
