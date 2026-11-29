<?php

namespace App\Data;

use App\Enums\ShippingService;
use App\Services\Money;

final readonly class ShippingQuote
{
    public function __construct(
        public ShippingService $service,
        public int $priceCents,
        public int $days,
    ) {}

    /** @return array{service: string, label: string, price_cents: int, price: string, days: int, text: string} */
    public function toArray(): array
    {
        $price = $this->priceCents === 0 ? 'Grátis' : Money::format($this->priceCents);
        $days = $this->days === 1 ? 'até 1 dia útil' : "até {$this->days} dias úteis";

        return [
            'service' => $this->service->value,
            'label' => $this->service->label(),
            'price_cents' => $this->priceCents,
            'price' => $price,
            'days' => $this->days,
            'text' => "{$this->service->label()} — {$price} — {$days}",
        ];
    }
}
