<?php

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\StockAlert;
use App\Services\Catalog\CatalogQuery;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 * @param  list<array{slug: string, price: int, sale?: int|null, sizes: array<string, int>}>  $colors
 */
function sneaker(array $attributes = [], array $colors = [['slug' => 'preto', 'price' => 29990, 'sizes' => ['40' => 3]]]): Product
{
    $product = Product::factory()->create($attributes);

    foreach ($colors as $i => $c) {
        $color = $product->colors()->create([
            'name' => ucfirst($c['slug']), 'slug' => $c['slug'], 'hex' => '#000000',
            'price_cents' => $c['price'], 'sale_price_cents' => $c['sale'] ?? null, 'position' => $i,
        ]);
        foreach ($c['sizes'] as $size => $stock) {
            $color->variants()->create(['size' => (string) $size, 'sku' => "{$product->id}-{$c['slug']}-{$size}", 'stock' => $stock]);
        }
    }

    return $product;
}

it('lists men and unisex models on the men page, never kids', function () {
    $men = sneaker(['gender' => Gender::Male]);
    $unisex = sneaker(['gender' => Gender::Unisex]);
    sneaker(['gender' => Gender::Kids]);

    $this->get('/masculino')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Store/Listing')
        ->where('pagination.total', 2)
        ->where('products', fn ($products) => collect($products)->pluck('id')->sort()->values()->all() === collect([$men->id, $unisex->id])->sort()->values()->all())
    );
});

it('filters by size using only sizes in stock, and the facet count matches the results', function () {
    $hasSize = sneaker(colors: [['slug' => 'preto', 'price' => 29990, 'sizes' => ['40' => 2, '41' => 0]]]);
    sneaker(colors: [['slug' => 'azul', 'price' => 29990, 'sizes' => ['41' => 0, '42' => 5]]]);

    $this->get('/busca?tamanho=41')->assertInertia(fn (Assert $page) => $page->where('pagination.total', 0));

    $this->get('/busca?tamanho=40')->assertInertia(fn (Assert $page) => $page
        ->where('pagination.total', 1)
        ->where('products.0.id', $hasSize->id)
        ->where('facets.tamanho', fn ($options) => collect($options)->firstWhere('value', '40')['count'] === 1)
    );
});

it('applies color, price and discount to the same color', function () {
    // Cheap color is not on sale; the discounted color is expensive.
    sneaker(colors: [
        ['slug' => 'preto', 'price' => 19990, 'sizes' => ['40' => 1]],
        ['slug' => 'azul', 'price' => 49990, 'sale' => 34990, 'sizes' => ['40' => 1]],
    ]);

    $this->get('/busca?desconto=20&preco_max=250')->assertInertia(fn (Assert $page) => $page->where('pagination.total', 0));
    $this->get('/busca?desconto=20&cor=azul')->assertInertia(fn (Assert $page) => $page->where('pagination.total', 1));
    $this->get('/ofertas')->assertInertia(fn (Assert $page) => $page->where('pagination.total', 1));
});

it('sorts by lowest price', function () {
    $expensive = sneaker(colors: [['slug' => 'preto', 'price' => 59990, 'sizes' => ['40' => 1]]]);
    $cheap = sneaker(colors: [['slug' => 'preto', 'price' => 39990, 'sale' => 19990, 'sizes' => ['40' => 1]]]);

    $this->get('/busca?ordem=menor-preco')->assertInertia(fn (Assert $page) => $page
        ->where('products.0.id', $cheap->id)
        ->where('products.1.id', $expensive->id)
        ->where('products.0.price.formatted', 'R$ 199,90')
        ->where('products.0.price.list_formatted', 'R$ 399,90')
    );
});

it('finds products by brand name and logs the search', function () {
    $brand = Brand::factory()->create(['name' => 'Kaeté', 'slug' => 'kaete']);
    $product = sneaker(['brand_id' => $brand->id]);
    sneaker();

    $this->get('/busca?q=kaeté')->assertInertia(fn (Assert $page) => $page
        ->where('pagination.total', 1)
        ->where('products.0.id', $product->id)
    );

    expect(SearchLog::query()->where('term', 'kaeté')->value('results_count'))->toBe(1);
});

it('drops generic words and expands synonyms when ranking', function () {
    expect(app(CatalogQuery::class)->rankingTerms('Tênis de Corrida'))->toBe('corrida run running')
        ->and(app(CatalogQuery::class)->rankingTerms('tenis'))->toBe('');
});

it('shows the category page and 404s unknown segments', function () {
    Category::factory()->create(['name' => 'Corrida', 'slug' => 'corrida']);

    $this->get('/corrida')->assertOk()->assertInertia(fn (Assert $page) => $page->where('title', 'Tênis de Corrida'));
    $this->get('/nao-existe')->assertNotFound();
});

it('renders the product page with the requested color and server-side availability', function () {
    $product = sneaker(colors: [
        ['slug' => 'preto', 'price' => 29990, 'sizes' => ['40' => 0, '41' => 2]],
        ['slug' => 'branco', 'price' => 31990, 'sizes' => ['40' => 1]],
    ]);

    $this->get("/produto/{$product->slug}?cor=branco")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Store/Product')
        ->where('selectedColor', 'branco')
        ->where('product.colors.0.sizes.0.available', false)
        ->where('product.colors.0.sizes.1.low_stock', true)
        ->where('product.colors.1.price.formatted', 'R$ 319,90')
    );
});

it('hides inactive products', function () {
    $product = sneaker(['is_active' => false]);

    $this->get("/produto/{$product->slug}")->assertNotFound();
});

it('stores a stock alert once per e-mail and size', function () {
    $variant = sneaker()->colors()->first()->variants()->first();

    $this->post('/avise-me', ['variant_id' => $variant->id, 'email' => 'Ana@Example.com'])->assertSessionHas('success');
    $this->post('/avise-me', ['variant_id' => $variant->id, 'email' => 'ana@example.com']);
    $this->post('/avise-me', ['variant_id' => $variant->id, 'email' => 'não-é-email'])->assertSessionHasErrors('email');

    expect(StockAlert::query()->count())->toBe(1);
});

it('returns search suggestions as JSON', function () {
    Brand::factory()->create(['name' => 'Nuvra', 'slug' => 'nuvra']);

    $this->getJson('/busca/sugestoes?q=nu')->assertOk()->assertJsonPath('brands.0.label', 'Nuvra');
    $this->getJson('/busca/sugestoes?q=n')->assertOk()->assertJsonStructure(['popular']);
});
