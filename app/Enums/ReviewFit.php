<?php

namespace App\Enums;

enum ReviewFit: string
{
    case Small = 'small';
    case TrueToSize = 'true_to_size';
    case Large = 'large';

    public function label(): string
    {
        return match ($this) {
            self::Small => 'Pequeno',
            self::TrueToSize => 'Tamanho ideal',
            self::Large => 'Grande',
        };
    }
}
