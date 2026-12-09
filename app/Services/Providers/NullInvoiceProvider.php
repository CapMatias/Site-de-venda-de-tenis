<?php

namespace App\Services\Providers;

use App\Contracts\InvoiceProvider;
use App\Data\InvoiceResult;
use App\Models\Order;

/**
 * Default: no ERP. The accountant issues the NF-e elsewhere and staff attach number, key
 * and the XML/PDF on the order page, so issue/cancel only report what was attached.
 */
class NullInvoiceProvider implements InvoiceProvider
{
    public function issue(Order $order): InvoiceResult
    {
        return InvoiceResult::fromOrder($order);
    }

    public function cancel(Order $order, string $reason): void {}

    public function status(Order $order): InvoiceResult
    {
        return InvoiceResult::fromOrder($order);
    }
}
