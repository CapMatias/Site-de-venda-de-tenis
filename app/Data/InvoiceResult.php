<?php

namespace App\Data;

use App\Models\Order;

final readonly class InvoiceResult
{
    public function __construct(
        public string $status,
        public ?string $number = null,
        public ?string $key = null,
        public ?string $url = null,
    ) {}

    public static function fromOrder(Order $order): self
    {
        return new self($order->invoice_status ?? 'pending', $order->invoice_number, $order->invoice_key, $order->invoice_url);
    }
}
