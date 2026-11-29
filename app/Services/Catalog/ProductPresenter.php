<?php

namespace App\Services\Catalog;

use App\Enums\ReviewFit;
use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\Variant;
use App\Services\Money;
use App\Services\Settings;

/**
 * Turns models into the exact props the Vue pages render. Prices, installments
 * and availability are computed here — never in the browser.
 */
class ProductPresenter
{
    private const NEW_DAYS = 45;

    public function __construct(private Settings $settings) {}

    /**
     * Product card for listings and shelves. Expects brand and colors.images loaded.
     *
     * @param  list<string>  $preferColors  color slugs from an active color filter
     * @return array<string, mixed>
     */
    public function card(Product $product, array $preferColors = []): array
    {
        $colors = $product->colors;
        // Show the cheapest in-stock color (within the color filter, if any) so price sorting matches the card.
        $candidates = $preferColors ? $colors->filter(fn (ProductColor $c) => in_array($c->slug, $preferColors, true)) : $colors;
        $display = ($candidates->isNotEmpty() ? $candidates : $colors)
            ->sortBy([
                fn (ProductColor $a, ProductColor $b) => (int) ($b->in_stock ?? true) <=> (int) ($a->in_stock ?? true), // buyable first
                fn (ProductColor $a, ProductColor $b) => $a->currentPriceCents() <=> $b->currentPriceCents(),
                ['position', 'asc'],
            ])
            ->first();
        $images = $display->images ?? collect();
        $price = $display ? $this->price($display) : null;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'url' => $this->url($product, $display && $display->isNot($colors->first()) ? $display : null),
            'brand' => $product->brand->name,
            'rating' => (float) $product->rating_avg,
            'rating_count' => $product->rating_count,
            'image' => $this->image($images->first(), $product->name),
            'image_hover' => $images->count() > 1 ? $this->image($images->get(1), $product->name) : null,
            'badge' => match (true) {
                ($price['discount_percent'] ?? null) !== null => ['type' => 'discount', 'label' => "-{$price['discount_percent']}%"],
                $product->launched_at?->greaterThan(now()->subDays(self::NEW_DAYS)) ?? false => ['type' => 'new', 'label' => 'Lançamento'],
                default => null,
            },
            'price' => $price,
            'colors' => $colors->map(fn (ProductColor $c) => ['name' => $c->name, 'slug' => $c->slug, 'hex' => $c->hex])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function detail(Product $product): array
    {
        $product->loadMissing(['brand', 'category', 'colors.images', 'colors.variants']);
        $lowStock = $this->settings->int('low_stock_threshold');

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'url' => $this->url($product),
            'reference' => $product->reference,
            'description' => $product->description, // trusted HTML from the admin editor
            'specs' => $product->specs ?? [],
            'gender' => ['value' => $product->gender->value, 'label' => $product->gender->label()],
            'brand' => ['name' => $product->brand->name, 'slug' => $product->brand->slug],
            'category' => ['name' => $product->category->name, 'slug' => $product->category->slug],
            'rating' => (float) $product->rating_avg,
            'rating_count' => $product->rating_count,
            'seo_title' => $product->seo_title,
            'seo_description' => $product->seo_description,
            'max_quantity' => $this->settings->int('max_quantity_per_item'),
            'colors' => $product->colors->map(fn (ProductColor $color) => [
                'id' => $color->id,
                'name' => $color->name,
                'slug' => $color->slug,
                'hex' => $color->hex,
                'price' => $this->price($color),
                'installment_table' => Money::installmentTable($color->currentPriceCents()),
                'images' => $color->images->map(fn (ProductImage $i) => $this->image($i, $product->name))->all(),
                'in_stock' => $color->variants->contains(fn (Variant $v) => $v->available() > 0),
                'sizes' => $color->variants
                    ->sortBy(fn (Variant $v) => (float) $v->size)
                    ->map(fn (Variant $v) => [
                        'variant_id' => $v->id,
                        'size' => $v->size,
                        'available' => $v->available() > 0,
                        'low_stock' => $v->available() > 0 && $v->available() <= $lowStock,
                        'sku' => $v->sku,
                        'ean' => $v->ean,
                    ])->values()->all(),
            ])->all(),
        ];
    }

    /**
     * Ratings summary, fit consensus and the first approved reviews.
     *
     * @return array<string, mixed>
     */
    public function reviews(Product $product, int $limit = 6): array
    {
        $approved = $product->reviews()->where('status', ReviewStatus::Approved);

        $distribution = (clone $approved)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $fits = (clone $approved)->whereNotNull('fit')->selectRaw('fit, COUNT(*) as total')->groupBy('fit')->pluck('total', 'fit');
        $topFit = $fits->sortDesc()->keys()->first();

        return [
            'average' => (float) $product->rating_avg,
            'count' => $product->rating_count,
            'distribution' => collect([5, 4, 3, 2, 1])->map(fn (int $star) => ['stars' => $star, 'count' => (int) ($distribution[$star] ?? 0)])->all(),
            'fit' => $topFit && $fits->sum() >= 3 ? ReviewFit::from($topFit)->label() : null,
            'with_photos' => (clone $approved)->has('photos')->count(),
            'items' => (clone $approved)->with(['user:id,name', 'photos'])->latest()->limit($limit)->get()
                ->map(fn (Review $r) => [
                    'id' => $r->id,
                    'rating' => $r->rating,
                    'title' => $r->title,
                    'body' => $r->body,
                    'fit' => $r->fit?->label(),
                    'author' => $this->firstNameAndInitial($r->user->name),
                    'date' => $r->created_at?->translatedFormat('d \d\e F \d\e Y'),
                    'verified' => $r->order_id !== null,
                    'helpful_count' => $r->helpful_count,
                    'store_reply' => $r->store_reply,
                    'photos' => $r->photos->map(fn ($p) => ['url' => $p->path])->all(),
                ])->all(),
        ];
    }

    /** @return array<string, int|string|null> */
    public function price(ProductColor $color): array
    {
        return Money::present($color->currentPriceCents(), $color->sale_price_cents !== null ? $color->price_cents : null);
    }

    public function url(Product $product, ?ProductColor $color = null): string
    {
        return route('product.show', array_filter(['product' => $product->slug, 'cor' => $color?->slug]), false);
    }

    /** @return array{url: string, alt: string}|null */
    private function image(?ProductImage $image, string $fallbackAlt): ?array
    {
        return $image ? ['url' => $image->url(), 'alt' => $image->alt ?? $fallbackAlt] : null;
    }

    /** LGPD: public reviews show only "Ana P." */
    private function firstNameAndInitial(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];

        return count($parts) > 1 ? $parts[0].' '.mb_substr(end($parts), 0, 1).'.' : $parts[0];
    }
}
