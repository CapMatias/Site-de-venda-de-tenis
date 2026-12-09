<?php

namespace App\Actions\AfterSales;

use App\Enums\OrderStatus;
use App\Enums\ReviewFit;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Only customers with a delivered order of the product can review it; reviews wait for moderation (docs/03 §3.9). */
class SubmitReview
{
    public function __construct(private ImageStorage $photos) {}

    /**
     * @param  array{rating: int, title: string, body: string, fit: ?string}  $data
     * @param  list<UploadedFile>  $photos
     *
     * @throws ValidationException
     */
    public function __invoke(User $user, int $productId, array $data, array $photos = []): Review
    {
        $order = self::deliveredOrderWith($user, $productId)
            ?? throw ValidationException::withMessages(['product_id' => 'Você pode avaliar produtos de pedidos já entregues.']);

        if (Review::query()->where('user_id', $user->id)->where('product_id', $productId)->exists()) {
            throw ValidationException::withMessages(['product_id' => 'Você já avaliou este produto.']);
        }

        return DB::transaction(function () use ($user, $productId, $order, $data, $photos) {
            $review = Review::query()->create([
                'product_id' => $productId,
                'user_id' => $user->id,
                'order_id' => $order->id, // "Compra verificada"
                'rating' => $data['rating'],
                'title' => $data['title'],
                'body' => $data['body'],
                'fit' => $data['fit'] !== null ? ReviewFit::from($data['fit']) : null,
                'status' => ReviewStatus::Pending,
            ]);
            foreach ($photos as $photo) {
                $review->photos()->create(['path' => $this->photos->store($photo, "reviews/{$review->id}")]);
            }

            return $review;
        });
    }

    public static function deliveredOrderWith(User $user, int $productId): ?Order
    {
        return $user->orders()
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items.variant.color', fn ($color) => $color->where('product_id', $productId))
            ->latest('id')
            ->first();
    }
}
