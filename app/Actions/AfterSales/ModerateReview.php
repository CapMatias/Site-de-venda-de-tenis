<?php

namespace App\Actions\AfterSales;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;

/** Moderation (the admin screen arrives in Phase 6): the product average counts approved reviews only. */
class ModerateReview
{
    public function approve(Review $review): void
    {
        $review->update(['status' => ReviewStatus::Approved]);
        $this->recalculate($review->product);
    }

    public function reject(Review $review): void
    {
        $review->update(['status' => ReviewStatus::Rejected]);
        $this->recalculate($review->product);
    }

    private function recalculate(Product $product): void
    {
        $approved = $product->reviews()->where('status', ReviewStatus::Approved);

        $product->update([
            'rating_avg' => round((float) (clone $approved)->avg('rating'), 2),
            'rating_count' => (clone $approved)->count(),
        ]);
    }
}
