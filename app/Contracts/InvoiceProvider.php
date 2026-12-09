<?php

namespace App\Contracts;

use App\Data\InvoiceResult;
use App\Models\Order;

/** NF-e issuer (docs/05 §5.6). Bling/Tiny plug in here once the client picks one. */
interface InvoiceProvider
{
    public function issue(Order $order): InvoiceResult;

    public function cancel(Order $order, string $reason): void;

    public function status(Order $order): InvoiceResult;
}
