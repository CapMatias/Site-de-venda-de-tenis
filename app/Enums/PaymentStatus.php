<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case InProcess = 'in_process';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Refunded = 'refunded';
    case ChargedBack = 'charged_back';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Approved => 'Aprovado',
            self::InProcess => 'Em análise',
            self::Rejected => 'Recusado',
            self::Cancelled => 'Cancelado',
            self::Expired => 'Expirado',
            self::Refunded => 'Estornado',
            self::ChargedBack => 'Contestado',
        };
    }
}
