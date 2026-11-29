<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case LabelIssued = 'label_issued';
    case InTransit = 'in_transit';
    case Received = 'received';
    case Completed = 'completed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitada',
            self::Approved => 'Aprovada',
            self::Rejected => 'Recusada',
            self::LabelIssued => 'Etiqueta emitida',
            self::InTransit => 'Em trânsito',
            self::Received => 'Recebida',
            self::Completed => 'Concluída',
            self::Canceled => 'Cancelada',
        };
    }
}
