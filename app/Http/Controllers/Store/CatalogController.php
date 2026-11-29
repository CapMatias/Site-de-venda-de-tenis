<?php

namespace App\Http\Controllers\Store;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SearchLog;
use App\Services\Catalog\CatalogFilters;
use App\Services\Catalog\CatalogQuery;
use App\Services\Catalog\ProductPresenter;
use App\Services\Settings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    private const GENDER_PAGES = [
        'masculino' => [Gender::Male, 'Tênis masculinos'],
        'feminino' => [Gender::Female, 'Tênis femininos'],
        'infantil' => [Gender::Kids, 'Tênis infantis'],
    ];

    public function __construct(
        private CatalogQuery $catalog,
        private ProductPresenter $presenter,
        private Settings $settings,
    ) {}

    /** /masculino, /feminino, /infantil, /ofertas and /{category} */
    public function segment(Request $request, string $segment): Response
    {
        if (isset(self::GENDER_PAGES[$segment])) {
            [$gender, $title] = self::GENDER_PAGES[$segment];

            return $this->listing($request, ['gender' => $gender], $title, "/{$segment}", [['label' => $gender->label(), 'url' => "/{$segment}"]]);
        }

        if ($segment === 'ofertas') {
            return $this->listing($request, ['offers' => true], 'Ofertas', '/ofertas', [['label' => 'Ofertas', 'url' => '/ofertas']]);
        }

        $category = Category::query()->where('slug', $segment)->firstOrFail();

        return $this->listing(
            $request,
            ['category' => $category->slug],
            "Tênis de {$category->name}",
            "/{$category->slug}",
            [['label' => $category->name, 'url' => "/{$category->slug}"]],
        );
    }

    public function brand(Request $request, Brand $brand): Response
    {
        return $this->listing(
            $request,
            ['brand' => $brand->slug],
            "Tênis {$brand->name}",
            "/marca/{$brand->slug}",
            [['label' => 'Marcas', 'url' => '/marcas'], ['label' => $brand->name, 'url' => "/marca/{$brand->slug}"]],
        );
    }

    public function brands(): Response
    {
        return Inertia::render('Store/Brands', [
            'brands' => Brand::query()->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('name')->get()
                ->map(fn (Brand $b) => ['name' => $b->name, 'url' => "/marca/{$b->slug}", 'count' => $b->products_count]),
            'canonical' => url('/marcas'),
        ]);
    }

    public function search(Request $request): Response
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 80);

        if ($term === '') {
            return $this->listing($request, [], 'Todos os tênis', '/busca', [['label' => 'Busca', 'url' => '/busca']]);
        }

        $response = $this->listing($request, ['term' => $term], "Resultados para “{$term}”", '/busca', [['label' => 'Busca', 'url' => '/busca']], noindex: true);

        // Log once per search (first page), feeding "termos populares" and the no-result report.
        if ((int) $request->query('pagina', 1) === 1 && ! $request->header('X-Inertia-Partial-Data')) {
            SearchLog::query()->create([
                'term' => mb_strtolower($term),
                'results_count' => count($this->catalog->searchIds($term)),
                'user_id' => $request->user()?->id,
            ]);
        }

        return $response;
    }

    /**
     * @param  array{gender?: Gender, category?: string, brand?: string, offers?: bool, term?: string}  $context
     * @param  list<array{label: string, url: string}>  $breadcrumbs
     */
    private function listing(Request $request, array $context, string $title, string $path, array $breadcrumbs, bool $noindex = false): Response
    {
        $filters = CatalogFilters::fromRequest($request, $context);
        $page = $this->catalog->paginate($filters, $this->settings->int('products_per_page'));
        $cards = array_map(fn (Product $p) => $this->presenter->card($p, $filters->colors), $page->items());

        $canonical = url($path).($page->currentPage() > 1 ? '?pagina='.$page->currentPage() : '');

        return Inertia::render('Store/Listing', [
            'title' => $title,
            'path' => $path,
            'term' => $context['term'] ?? null,
            'breadcrumbs' => $breadcrumbs,
            'canonical' => $canonical,
            'noindex' => $noindex || $filters->hasUserFilters(),
            'products' => Inertia::merge($cards),
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'next_url' => $page->nextPageUrl(),
            ],
            'filters' => $filters->toQuery(),
            'facets' => fn () => $this->catalog->facets($filters),
            'sorts' => collect(CatalogFilters::SORTS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'suggestions' => $page->total() === 0 ? $this->fallbackSuggestions() : [],
        ]);
    }

    /**
     * Empty state: best sellers that are in stock.
     *
     * @return list<array<string, mixed>>
     */
    private function fallbackSuggestions(): array
    {
        $filters = new CatalogFilters(availableOnly: true, sort: 'mais-vendidos');

        return $this->catalog->sorted($this->catalog->query($filters), $filters)
            ->with(CatalogQuery::cardRelations())->limit(4)->get()
            ->map(fn (Product $p) => $this->presenter->card($p))->all();
    }
}
