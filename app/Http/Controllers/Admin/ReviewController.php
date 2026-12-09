<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AfterSales\ModerateReview;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->validate(['status' => ['nullable', Rule::enum(ReviewStatus::class)]])['status'] ?? ReviewStatus::Pending->value;

        $reviews = Review::query()
            ->with(['product:id,name,slug', 'user:id,name', 'photos'])
            ->where('status', $status)
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Review $r) => [
                'id' => $r->id,
                'date' => $r->created_at?->format('d/m/Y'),
                'product' => $r->product->name,
                'product_url' => "/produto/{$r->product->slug}",
                'author' => $r->user->name ?? 'Cliente',
                'rating' => $r->rating,
                'title' => $r->title,
                'body' => $r->body,
                'photos' => $r->photos->pluck('path'),
                'store_reply' => $r->store_reply,
            ]);

        return Inertia::render('Admin/Reviews', ['reviews' => $reviews, 'status' => $status]);
    }

    public function moderate(Request $request, Review $review, ModerateReview $moderate): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'store_reply' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->has('store_reply')) {
            $review->update(['store_reply' => $data['store_reply'] ?: null]);
        }
        $data['action'] === 'approve' ? $moderate->approve($review) : $moderate->reject($review);
        Audit::log("review.{$data['action']}d", $review);

        return back()->with('success', $data['action'] === 'approve' ? 'Avaliação publicada.' : 'Avaliação recusada.');
    }
}
