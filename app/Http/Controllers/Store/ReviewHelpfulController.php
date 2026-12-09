<?php

namespace App\Http\Controllers\Store;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Útil" on product reviews (docs/03 §3.5): one vote per browser session. */
class ReviewHelpfulController extends Controller
{
    private const SESSION_KEY = 'reviews.helpful';

    public function __invoke(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->status === ReviewStatus::Approved, 404);

        $voted = (array) $request->session()->get(self::SESSION_KEY, []);
        if (! in_array($review->id, $voted, true)) {
            $review->increment('helpful_count');
            $request->session()->put(self::SESSION_KEY, [...$voted, $review->id]);
        }

        return back();
    }
}
