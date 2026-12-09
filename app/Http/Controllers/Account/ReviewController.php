<?php

namespace App\Http\Controllers\Account;

use App\Actions\AfterSales\SubmitReview;
use App\Enums\OrderStatus;
use App\Enums\ReviewFit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreReviewRequest;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Minha conta → Avaliações (docs/03 §3.9). */
class ReviewController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $reviewed = $user->reviews()->pluck('product_id')->all();

        // One entry per delivered product not reviewed yet.
        $pending = OrderItem::query()
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->id)->where('status', OrderStatus::Delivered))
            ->with('variant.color.product')
            ->latest('id')
            ->get()
            ->filter(fn (OrderItem $item) => $item->variant !== null && ! in_array($item->variant->color->product_id, $reviewed, true))
            ->unique(fn (OrderItem $item) => $item->variant?->color->product_id)
            ->map(fn (OrderItem $item) => [
                'product_id' => $item->variant?->color->product_id,
                'name' => $item->product_name,
                'color' => $item->color_name,
                'image' => $item->image_path,
            ])->values()->all();

        return Inertia::render('Account/Reviews', [
            'pending' => $pending,
            'reviews' => $user->reviews()->with('product:id,name,slug')->latest('id')->get()->map(fn (Review $review) => [
                'id' => $review->id,
                'product' => $review->product->name,
                'url' => route('product.show', $review->product, false),
                'rating' => $review->rating,
                'title' => $review->title,
                'status' => $review->status->value,
                'status_label' => match ($review->status->value) {
                    'approved' => 'Publicada',
                    'rejected' => 'Não publicada',
                    default => 'Em moderação',
                },
                'date' => $review->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y'),
            ])->all(),
            'fits' => array_map(fn (ReviewFit $fit) => ['value' => $fit->value, 'label' => $fit->label()], ReviewFit::cases()),
        ]);
    }

    public function store(StoreReviewRequest $request, #[CurrentUser] User $user, SubmitReview $submit): RedirectResponse
    {
        $submit($user, $request->integer('product_id'), [
            'rating' => $request->integer('rating'),
            'title' => $request->string('title')->trim()->toString(),
            'body' => $request->string('body')->trim()->toString(),
            'fit' => $request->input('fit'),
        ], array_values($request->file('photos', [])));

        return back()->with('success', 'Avaliação enviada! Ela aparece na loja depois da moderação.');
    }
}
