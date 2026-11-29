<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Product;
use App\Services\Catalog\CatalogFilters;
use App\Services\Catalog\CatalogQuery;
use App\Services\Catalog\ProductPresenter;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(private CatalogQuery $catalog, private ProductPresenter $presenter) {}

    public function __invoke(): Response
    {
        $brand = Brand::query()->withCount('products')->orderByDesc('products_count')->first();

        $shelves = [
            ['title' => 'Lançamentos', 'url' => '/busca?ordem=lancamentos', 'filters' => new CatalogFilters(availableOnly: true, sort: 'lancamentos')],
            ['title' => 'Mais vendidos', 'url' => '/busca?ordem=mais-vendidos', 'filters' => new CatalogFilters(availableOnly: true, sort: 'mais-vendidos')],
            ['title' => 'Ofertas', 'url' => '/ofertas', 'filters' => new CatalogFilters(offersOnly: true, availableOnly: true, sort: 'maior-desconto')],
            ['title' => 'Para correr', 'url' => '/corrida', 'filters' => new CatalogFilters(contextCategory: 'corrida', availableOnly: true, sort: 'mais-vendidos')],
        ];

        if ($brand) {
            $shelves[] = ['title' => "Destaques {$brand->name}", 'url' => "/marca/{$brand->slug}", 'filters' => new CatalogFilters(contextBrand: $brand->slug, availableOnly: true)];
        }

        return Inertia::render('Store/Home', [
            'banners' => Banner::query()->live()->get()->map(fn (Banner $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'url' => $b->url,
                'desktop' => $b->image_desktop,
                'mobile' => $b->image_mobile,
            ]),
            'shelves' => array_map(fn (array $s) => [
                'title' => $s['title'],
                'url' => $s['url'],
                'products' => $this->catalog->sorted($this->catalog->query($s['filters']), $s['filters'])
                    ->with(CatalogQuery::cardRelations())->limit(10)->get()
                    ->map(fn (Product $p) => $this->presenter->card($p))->all(),
            ], $shelves),
            'canonical' => url('/'),
        ]);
    }
}
