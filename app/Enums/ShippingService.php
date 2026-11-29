<?php

namespace App\Enums;

enum ShippingService: string
{
    case Pac = 'pac';
    case Sedex = 'sedex';

    public function label(): string
    {
        return match ($this) {
            self::Pac => 'PAC',
            self::Sedex => 'SEDEX',
        };
    }
}
