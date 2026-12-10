<?php

namespace App\Actions\Admin;

use App\Models\ProductColor;
use App\Models\Promotion;
use Illuminate\Support\Facades\DB;

/** Runs every minute: starts due promotions and ends expired ones (restoring the previous "por" price). */
class ApplyPromotions
{
    public function __invoke(): void
    {
        Promotion::query()->where('status', 'scheduled')->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->eachById(fn (Promotion $p) => $this->start($p));
        Promotion::query()->whereIn('status', ['scheduled', 'active'])->where('ends_at', '<=', now())
            ->eachById(fn (Promotion $p) => $this->end($p));
    }

    public function start(Promotion $promotion): void
    {
        DB::transaction(function () use ($promotion) {
            $previous = [];
            foreach (ProductColor::query()->whereIn('id', $promotion->product_color_ids)->lockForUpdate()->get() as $color) {
                $previous[$color->id] = $color->sale_price_cents;
                $color->update(['sale_price_cents' => $promotion->priceFor($color)]);
            }
            $promotion->update(['status' => 'active', 'previous_prices' => $previous]);
        });
    }

    public function end(Promotion $promotion): void
    {
        DB::transaction(function () use ($promotion) {
            if ($promotion->status === 'active') {
                foreach (ProductColor::query()->whereIn('id', $promotion->product_color_ids)->lockForUpdate()->get() as $color) {
                    // Keep prices someone edited by hand while the promotion ran.
                    if ($color->sale_price_cents === $promotion->priceFor($color)) {
                        $color->update(['sale_price_cents' => $promotion->previous_prices[$color->id] ?? null]);
                    }
                }
            }
            $promotion->update(['status' => 'ended']);
        });
    }
}
