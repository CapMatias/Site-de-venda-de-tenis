<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SearchLog;
use App\Services\Catalog\CatalogFilters;
use App\Services\Catalog\CatalogQuery;
use App\Services\Catalog\ProductPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Autocomplete for the header search box (docs/03 §3.4). JSON, not an Inertia page. */
class SearchSuggestionController extends Controller
{
    public function __construct(private CatalogQuery $catalog, private ProductPresenter $presenter) {}

    public function __invoke(Request $request): JsonResponse
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 80);

        if (mb_strlen($term) < 2) {
            return response()->json(['popular' => $this->popular()]);
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
        $filters = new CatalogFilters(term: $term, sort: 'relevancia');

        return response()->json([
            'terms' => SearchLog::query()->where('term', 'like', $like)->where('results_count', '>', 0)
                ->selectRaw('term, COUNT(*) as hits')->groupBy('term')->orderByDesc('hits')->limit(4)->pluck('term'),
            'categories' => Category::query()->where('name', 'like', $like)->limit(3)->get()
                ->map(fn (Category $c) => ['label' => $c->name, 'url' => "/{$c->slug}"]),
            'brands' => Brand::query()->where('name', 'like', $like)->limit(3)->get()
                ->map(fn (Brand $b) => ['label' => $b->name, 'url' => "/marca/{$b->slug}"]),
            'products' => $this->catalog->sorted($this->catalog->query($filters), $filters)
                ->with(CatalogQuery::cardRelations())->limit(4)->get()
                ->map(function (Product $p) {
                    $card = $this->presenter->card($p);

                    return ['name' => $card['name'], 'url' => $card['url'], 'image' => $card['image'], 'price' => $card['price']['formatted'] ?? null];
                }),
        ]);
    }

    /** @return list<string> */
    private function popular(): array
    {
        return Cache::remember('search.popular', now()->addHour(), function () {
            $terms = SearchLog::query()->where('results_count', '>', 0)->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('term, COUNT(*) as hits')->groupBy('term')->orderByDesc('hits')->limit(6)->pluck('term')->all();

            return $terms ?: config('search.popular_fallback');
        });
    }
}
