<?php

namespace App\Services\Catalog;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\Variant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Builds listing queries. Facet counts reuse exactly the same query builder as
 * the results, so the numbers always match what the shopper sees.
 */
class CatalogQuery
{
    private const PRICE_SQL = 'COALESCE(product_colors.sale_price_cents, product_colors.price_cents)';

    /** @var array<string, list<int>> */
    private array $searchCache = [];

    /**
     * Relations a product card needs. Colors carry an in_stock flag so the card can prefer a buyable color.
     *
     * @return array<int|string, mixed>
     */
    public static function cardRelations(): array
    {
        return [
            'brand:id,name,slug',
            'colors' => fn ($q) => $q->withExists(['variants as in_stock' => fn ($v) => $v->whereColumn('stock', '>', 'reserved')]),
            'colors.images',
        ];
    }

    /** @return Builder<Product> */
    public function query(CatalogFilters $f): Builder
    {
        $q = Product::query()->active();

        if ($f->contextGender) {
            // Men's and women's pages also list unisex models.
            $q->whereIn('products.gender', $f->contextGender === Gender::Kids
                ? [Gender::Kids]
                : [$f->contextGender, Gender::Unisex]);
        }
        if ($f->contextCategory) {
            $q->whereHas('category', fn (Builder $c) => $c->where('slug', $f->contextCategory));
        }
        if ($f->contextBrand) {
            $q->whereHas('brand', fn (Builder $b) => $b->where('slug', $f->contextBrand));
        }
        if ($f->term !== null) {
            $q->whereIn('products.id', $this->searchIds($f->term));
        }

        if ($f->genders) {
            $q->whereIn('products.gender', $f->genders);
        }
        if ($f->categories) {
            $q->whereHas('category', fn (Builder $c) => $c->whereIn('slug', $f->categories));
        }
        if ($f->brands) {
            $q->whereHas('brand', fn (Builder $b) => $b->whereIn('slug', $f->brands));
        }

        // Color, price, discount, size and availability must hold for the SAME color.
        $colorFiltered = $f->colors || $f->priceMinCents !== null || $f->priceMaxCents !== null
            || $f->minDiscount || $f->offersOnly || $f->sizes || $f->availableOnly;

        if ($colorFiltered) {
            $q->whereHas('colors', function (Builder $c) use ($f) {
                if ($f->colors) {
                    $c->whereIn('product_colors.slug', $f->colors);
                }
                if ($f->priceMinCents !== null) {
                    $c->whereRaw(self::PRICE_SQL.' >= ?', [$f->priceMinCents]);
                }
                if ($f->priceMaxCents !== null) {
                    $c->whereRaw(self::PRICE_SQL.' <= ?', [$f->priceMaxCents]);
                }
                if ($f->offersOnly || $f->minDiscount) {
                    $c->whereNotNull('product_colors.sale_price_cents');
                }
                if ($f->minDiscount) {
                    $c->whereRaw('product_colors.sale_price_cents * 100 <= product_colors.price_cents * ?', [100 - $f->minDiscount]);
                }
                if ($f->sizes || $f->availableOnly) {
                    $c->whereHas('variants', function (Builder $v) use ($f) {
                        if ($f->sizes) {
                            $v->whereIn('size', $f->sizes);
                        }
                        // A size filter only makes sense for sizes that can be bought.
                        $v->whereColumn('stock', '>', 'reserved');
                    });
                }
            });
        }

        return $q;
    }

    /** @return LengthAwarePaginator<int, Product> */
    public function paginate(CatalogFilters $f, int $perPage): LengthAwarePaginator
    {
        $q = $this->sorted($this->query($f), $f)
            ->with(CatalogQuery::cardRelations());

        return $q->paginate($perPage, ['products.*'], 'pagina')->withQueryString();
    }

    /**
     * @param  Builder<Product>  $q
     * @return Builder<Product>
     */
    public function sorted(Builder $q, CatalogFilters $f): Builder
    {
        $minPrice = ProductColor::query()
            ->selectRaw('MIN('.self::PRICE_SQL.')')
            ->whereColumn('product_colors.product_id', 'products.id');

        $maxDiscount = ProductColor::query()
            ->selectRaw('MAX(CASE WHEN sale_price_cents IS NULL THEN 0 ELSE (price_cents - sale_price_cents) * 100 / price_cents END)')
            ->whereColumn('product_colors.product_id', 'products.id');

        match ($f->sort) {
            'mais-vendidos' => $q->orderByDesc('products.sales_count'),
            'lancamentos' => $q->orderByDesc('products.launched_at'),
            'menor-preco' => $q->orderBy($minPrice),
            'maior-preco' => $q->orderByDesc($minPrice),
            'maior-desconto' => $q->orderByDesc($maxDiscount),
            'melhor-avaliados' => $q->orderByDesc('products.rating_avg')->orderByDesc('products.rating_count'),
            default => $this->relevance($q, $f),
        };

        return $q->orderBy('products.id');
    }

    /**
     * Options and counts for each filter group (docs/03 §3.3 "contagem por opção").
     *
     * shortcut: one COUNT query per option (~50 per page) is fine for a few thousand SKUs;
     * switch to grouped aggregate queries or Meilisearch facets when the catalog grows.
     *
     * @return array<string, list<array{value: string, label: string, count: int, hex?: string|null}>>
     */
    public function facets(CatalogFilters $f): array
    {
        $contextIds = $this->query(new CatalogFilters(
            contextGender: $f->contextGender,
            contextCategory: $f->contextCategory,
            contextBrand: $f->contextBrand,
            offersOnly: $f->offersOnly,
            term: $f->term,
        ))->pluck('products.id');

        $count = fn (string $group, string $value): int => $this->query($f->with($group, [$value]))->count();

        $sizes = Variant::query()
            ->join('product_colors', 'product_colors.id', '=', 'variants.product_color_id')
            ->whereIn('product_colors.product_id', $contextIds)
            ->distinct()->pluck('size')
            ->sortBy(fn ($s) => (int) $s)->values();

        $colors = ProductColor::query()->whereIn('product_id', $contextIds)
            ->select('slug', 'name', 'hex')->get()->unique('slug')->sortBy('name')->values();

        $facets = [
            'tamanho' => $sizes->map(fn ($s) => ['value' => (string) $s, 'label' => (string) $s, 'count' => $count('tamanho', (string) $s)])->all(),
            'marca' => Brand::query()->whereHas('products', fn (Builder $p) => $p->whereIn('products.id', $contextIds))
                ->orderBy('name')->get()
                ->map(fn (Brand $b) => ['value' => $b->slug, 'label' => $b->name, 'count' => $count('marca', $b->slug)])->all(),
            'cor' => $colors->map(fn (ProductColor $c) => ['value' => $c->slug, 'label' => $c->name, 'hex' => $c->hex, 'count' => $count('cor', $c->slug)])->all(),
            'desconto' => array_map(fn (int $d) => ['value' => (string) $d, 'label' => "{$d}% ou mais", 'count' => $this->query($f->with('desconto', [$d]))->count()], CatalogFilters::DISCOUNTS),
            'disponivel' => [['value' => '1', 'label' => 'Somente disponíveis', 'count' => $this->query($f->with('disponivel', [true]))->count()]],
        ];

        if (! $f->contextGender) {
            $genders = Product::query()->whereIn('id', $contextIds)->distinct()->pluck('gender');
            $facets['genero'] = collect(Gender::cases())
                ->filter(fn (Gender $g) => $genders->contains($g))
                ->map(fn (Gender $g) => ['value' => $g->value, 'label' => $g->label(), 'count' => $count('genero', $g->value)])
                ->values()->all();
        }

        if (! $f->contextCategory) {
            $facets['categoria'] = Category::query()->whereHas('products', fn (Builder $p) => $p->whereIn('products.id', $contextIds))
                ->orderBy('position')->get()
                ->map(fn (Category $c) => ['value' => $c->slug, 'label' => $c->name, 'count' => $count('categoria', $c->slug)])->all();
        }

        return $facets;
    }

    /**
     * Product ids matching a free-text term: FULLTEXT via Scout (name, description)
     * plus brand and category names.
     *
     * @return list<int>
     */
    public function searchIds(string $term): array
    {
        $key = Str::lower(trim($term));

        return $this->searchCache[$key] ??= $this->runSearch($key);
    }

    /** Words used to rank: stopwords removed, synonyms added. */
    public function rankingTerms(string $term): string
    {
        $stop = config('search.stopwords');
        $synonyms = config('search.synonyms');
        $words = array_filter(preg_split('/\s+/', Str::lower(trim($term))) ?: [], fn ($w) => $w !== '' && ! in_array($w, $stop, true));

        $expanded = [];
        foreach ($words as $word) {
            $expanded[] = $word;
            array_push($expanded, ...($synonyms[Str::ascii($word)] ?? []));
        }

        return implode(' ', array_unique($expanded));
    }

    /** @return list<int> */
    private function runSearch(string $term): array
    {
        $ranking = $this->rankingTerms($term);

        // Only generic words ("tênis"): everything matches.
        if ($ranking === '') {
            return Product::query()->active()->pluck('id')->all();
        }

        $fullText = Product::search($ranking)->keys()->map(fn ($id) => (int) $id)->all();

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
        $byName = Product::query()
            ->whereHas('brand', fn (Builder $b) => $b->where('name', 'like', $like))
            ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like))
            ->pluck('id')->all();

        return array_values(array_unique([...$fullText, ...$byName]));
    }

    /** @param Builder<Product> $q */
    private function relevance(Builder $q, CatalogFilters $f): void
    {
        $ranking = $f->term !== null ? $this->rankingTerms($f->term) : '';

        if ($ranking !== '') {
            $q->orderByRaw('MATCH(products.name, products.description) AGAINST (? IN NATURAL LANGUAGE MODE) DESC', [$ranking]);
        }

        $q->orderByDesc('products.is_featured')->orderByDesc('products.sales_count');
    }
}
