<?php

namespace App\Http\Controllers\Store;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalog\CatalogFilters;
use App\Services\Catalog\CatalogQuery;
use App\Services\Catalog\ProductPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private CatalogQuery $catalog, private ProductPresenter $presenter) {}

    public function show(Request $request, Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $detail = $this->presenter->detail($product);
        $colorSlugs = array_column($detail['colors'], 'slug');
        $selected = in_array($request->query('cor'), $colorSlugs, true) ? $request->query('cor') : ($colorSlugs[0] ?? null);

        $genderPath = match ($product->gender) {
            Gender::Male => '/masculino',
            Gender::Female => '/feminino',
            Gender::Kids => '/infantil',
            Gender::Unisex => null,
        };

        return Inertia::render('Store/Product', [
            'product' => $detail,
            'selectedColor' => $selected,
            'reviews' => $this->presenter->reviews($product),
            'breadcrumbs' => array_values(array_filter([
                $genderPath ? ['label' => $product->gender->label(), 'url' => $genderPath] : null,
                ['label' => $product->category->name, 'url' => "/{$product->category->slug}"],
                ['label' => $product->name, 'url' => $detail['url']],
            ])),
            'canonical' => url($detail['url']),
            'related' => fn () => $this->shelf(new CatalogFilters(contextCategory: $product->category->slug, availableOnly: true, sort: 'mais-vendidos'), $product),
            'moreFromBrand' => fn () => $this->shelf(new CatalogFilters(contextBrand: $product->brand->slug, availableOnly: true, sort: 'mais-vendidos'), $product),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function shelf(CatalogFilters $filters, Product $except): array
    {
        return $this->catalog->sorted($this->catalog->query($filters), $filters)
            ->whereKeyNot($except->id)
            ->with(CatalogQuery::cardRelations())->limit(8)->get()
            ->map(fn (Product $p) => $this->presenter->card($p))->all();
    }
}
