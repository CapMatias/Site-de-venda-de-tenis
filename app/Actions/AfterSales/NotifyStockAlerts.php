<?php

namespace App\Actions\AfterSales;

use App\Mail\BackInStockMail;
use App\Models\StockAlert;
use Illuminate\Support\Facades\Mail;

/**
 * "Avise-me": once a size is available again, each request gets one e-mail (docs/03 §3.10).
 * Polls instead of watching stock writes, so raw reservation updates are covered too.
 */
class NotifyStockAlerts
{
    public function __invoke(): int
    {
        $sent = 0;

        StockAlert::query()
            ->whereNull('notified_at')
            ->whereHas('variant', fn ($query) => $query->whereColumn('stock', '>', 'reserved')
                ->whereHas('color.product', fn ($product) => $product->active()))
            ->with('variant.color.product')
            ->eachById(function (StockAlert $alert) use (&$sent) {
                Mail::to($alert->email)->queue(new BackInStockMail($alert));
                $alert->update(['notified_at' => now()]);
                $sent++;
            });

        return $sent;
    }
}
