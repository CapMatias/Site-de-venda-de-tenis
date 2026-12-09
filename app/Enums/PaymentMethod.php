<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Pix = 'pix';
    case CreditCard = 'credit_card';
    case DebitCard = 'debit_card';
    case Boleto = 'boleto';
    case Wallet = 'wallet';

    public function isCard(): bool
    {
        return $this === self::CreditCard || $this === self::DebitCard;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::CreditCard => 'Cartão de crédito',
            self::DebitCard => 'Cartão de débito',
            self::Boleto => 'Boleto',
            self::Wallet => 'Saldo Mercado Pago',
        };
    }
}
