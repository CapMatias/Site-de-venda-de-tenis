<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductImage;
use App\Models\Variant;
use App\Services\Audit;
use App\Services\Money;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Produtos (docs/06): list, form, duplicate, bulk status. Colours and sizes: ProductColorController. */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'integer'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $products = Product::query()
            ->with(['brand:id,name', 'colors' => fn ($q) => $q->orderBy('position'), 'colors.images' => fn ($q) => $q->orderBy('position')])
            ->withSum('variants as stock_total', 'stock')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('reference', $term)
                ->orWhereHas('variants', fn ($v) => $v->where('sku', $term))))
            ->when($filters['brand'] ?? null, fn ($q, $id) => $q->where('brand_id', $id))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('is_active', $status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'brand' => $product->brand->name,
                'image' => $product->colors->first()?->images->first()?->path,
                'price' => ($color = $product->colors->first()) ? Money::format($color->currentPriceCents()) : '—',
                'stock' => (int) ($product->getAttribute('stock_total') ?? 0),
                'active' => $product->is_active,
            ]);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'filters' => $filters,
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Products/Edit', [...$this->options(), 'product' => null]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = new Product;
        $this->fill($product, $request);
        Audit::save('product.created', $product);

        return redirect()->route('admin.products.edit', $product->id)->with('success', 'Produto criado. Agora cadastre as cores, fotos e tamanhos.');
    }

    public function edit(Product $product): Response
    {
        $product->load(['colors' => fn ($q) => $q->orderBy('position'), 'colors.images' => fn ($q) => $q->orderBy('position'), 'colors.variants']);

        return Inertia::render('Admin/Products/Edit', [
            ...$this->options(),
            'product' => [
                ...$product->only(['id', 'name', 'slug', 'reference', 'brand_id', 'category_id', 'description', 'is_active', 'is_featured', 'seo_title', 'seo_description', 'google_category', 'ncm', 'tax_origin']),
                'gender' => $product->gender->value,
                'launched_at' => $product->launched_at?->toDateString(),
                'specs' => collect($product->specs ?? [])->map(fn ($value, $key) => ['key' => (string) $key, 'value' => (string) $value])->values(),
                'colors' => $product->colors->map(fn (ProductColor $color) => [
                    'id' => $color->id,
                    'name' => $color->name,
                    'hex' => $color->hex,
                    'price' => number_format($color->price_cents / 100, 2, '.', ''),
                    'sale_price' => $color->sale_price_cents !== null ? number_format($color->sale_price_cents / 100, 2, '.', '') : null,
                    'position' => $color->position,
                    'images' => $color->images->map(fn (ProductImage $image) => $image->only(['id', 'path', 'alt', 'position'])),
                    'variants' => $color->variants->sortBy(fn (Variant $v) => (float) $v->size)->values()->map(fn (Variant $v) => [
                        ...$v->only(['id', 'size', 'sku', 'ean', 'stock', 'reserved', 'weight_grams', 'height_cm', 'width_cm', 'length_cm']),
                        'stock_before' => $v->stock,
                    ]),
                ]),
            ],
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->fill($product, $request);
        Audit::save('product.updated', $product);

        return back()->with('success', 'Produto salvo.');
    }

    public function duplicate(Product $product): RedirectResponse
    {
        $product->load('colors.images', 'colors.variants');

        $copy = DB::transaction(function () use ($product) {
            $copy = $product->replicate(['rating_avg', 'rating_count', 'sales_count']);
            $copy->name = $product->name.' (cópia)';
            $copy->slug = $this->uniqueSlug($copy->name);
            $copy->reference = null;
            $copy->is_active = false; // reviewed before going live
            $copy->save();

            foreach ($product->colors as $color) {
                $newColor = $copy->colors()->create($color->only(['name', 'slug', 'hex', 'price_cents', 'sale_price_cents', 'position']));
                foreach ($color->images as $image) {
                    $newColor->images()->create($image->only(['path', 'alt', 'position']));
                }
                foreach ($color->variants as $variant) {
                    $newColor->variants()->create([
                        ...$variant->only(['size', 'weight_grams', 'height_cm', 'width_cm', 'length_cm']),
                        'sku' => ProductColorController::uniqueSku("{$variant->sku}-C"),
                        'stock' => 0,
                    ]);
                }
            }

            return $copy;
        });
        Audit::log('product.duplicated', $copy, ['from' => $product->id]);

        return redirect()->route('admin.products.edit', $copy->id)->with('success', 'Cópia criada (inativa). Revise e ative quando estiver pronta.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:activate,deactivate'],
        ]);
        $count = Product::query()->whereIn('id', $data['ids'])->update(['is_active' => $data['action'] === 'activate']);
        Audit::log('product.bulk_'.$data['action'], null, [], ['ids' => $data['ids']]);

        return back()->with('success', "{$count} produto(s) atualizado(s).");
    }

    private function fill(Product $product, ProductRequest $request): void
    {
        $data = $request->validated();
        $product->fill([
            ...collect($data)->except(['specs', 'description', 'slug'])->all(),
            'slug' => $data['slug'] ?? ($product->slug ?: $this->uniqueSlug($data['name'])),
            'description' => HtmlSanitizer::clean($data['description'] ?? null),
            'specs' => array_column(array_map(fn (array $row) => [trim($row['key']), trim($row['value'])], $data['specs'] ?? []), 1, 0),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        for ($i = 2; Product::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return [
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'genders' => array_map(fn (Gender $g) => ['value' => $g->value, 'label' => $g->label()], Gender::cases()),
        ];
    }
}
