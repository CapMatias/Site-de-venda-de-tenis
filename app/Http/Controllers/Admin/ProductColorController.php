<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ColorRequest;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductImage;
use App\Models\Variant;
use App\Services\Audit;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Cores, fotos e grade de tamanhos de um produto (docs/06 Produtos). */
class ProductColorController extends Controller
{
    public function store(ColorRequest $request, Product $product): RedirectResponse
    {
        $color = new ProductColor(['product_id' => $product->id]);
        $this->fill($color, $request);
        $color->slug = Str::slug($color->name);
        $color->position ??= (int) $product->colors()->max('position') + 1;
        Audit::save('color.created', $color);

        return back()->with('success', 'Cor adicionada.');
    }

    public function update(ColorRequest $request, ProductColor $color): RedirectResponse
    {
        $this->fill($color, $request);
        $color->slug = Str::slug($color->name);
        Audit::save('color.updated', $color); // price changes land in the audit log

        return back()->with('success', 'Cor salva.');
    }

    public function destroy(ProductColor $color): RedirectResponse
    {
        if ($color->variants()->where('reserved', '>', 0)->exists()) {
            return back()->with('error', 'Há pedidos em aberto com esta cor. Desative o produto em vez de excluir.');
        }
        Audit::log('color.deleted', $color, $color->only(['product_id', 'name', 'price_cents']));
        $color->delete();

        return back()->with('success', 'Cor excluída.');
    }

    public function uploadImages(Request $request, ProductColor $color, ImageStorage $storage): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], ['photos.*.*' => 'Envie fotos JPG, PNG ou WebP de até 8 MB.']);

        $color->loadMissing('product');
        $position = (int) $color->images()->max('position');
        foreach ($request->file('photos', []) as $file) {
            $color->images()->create([
                'path' => $storage->store($file, "products/{$color->id}"),
                'alt' => "{$color->product->name} {$color->name}",
                'position' => ++$position,
            ]);
        }

        return back()->with('success', 'Fotos enviadas.');
    }

    public function updateImage(Request $request, ProductImage $image): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:160'],
            'move' => ['nullable', 'in:up,down'],
        ]);

        if (array_key_exists('alt', $data)) {
            $image->update(['alt' => $data['alt']]);
        }
        if (isset($data['move'])) {
            $siblings = ProductImage::query()->where('product_color_id', $image->product_color_id)->orderBy('position')->orderBy('id')->get()->values();
            $index = $siblings->search(fn (ProductImage $i) => $i->id === $image->id);
            $swap = $siblings->get($data['move'] === 'up' ? $index - 1 : $index + 1);
            if ($index !== false && $swap !== null) {
                // Renumber so ties never block the swap.
                $order = $siblings->pluck('id')->all();
                [$order[$index], $order[$data['move'] === 'up' ? $index - 1 : $index + 1]] = [$swap->id, $image->id];
                foreach ($order as $position => $id) {
                    ProductImage::query()->whereKey($id)->update(['position' => $position]);
                }
            }
        }

        return back();
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        if (str_starts_with($image->path, '/storage/')) {
            Storage::disk('public')->delete(substr($image->path, strlen('/storage/')));
        }
        $image->delete();

        return back()->with('success', 'Foto removida.');
    }

    public function generateGrid(Request $request, ProductColor $color): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'integer', 'between:15,50'],
            'to' => ['required', 'integer', 'between:15,50', 'gte:from'],
        ]);
        $color->loadMissing('product');
        $existing = $color->variants()->pluck('size')->all();
        // New sizes copy the dimensions of the product's current sizes (else the table defaults).
        $template = Variant::query()->whereIn('product_color_id', $color->product->colors()->select('id'))->first();
        $prefix = Str::upper($color->product->reference ?: Str::substr(Str::slug($color->product->name, ''), 0, 8));

        $created = 0;
        for ($size = (int) $data['from']; $size <= (int) $data['to']; $size++) {
            if (in_array((string) $size, $existing, true)) {
                continue;
            }
            $color->variants()->create([
                'size' => (string) $size,
                'sku' => self::uniqueSku("{$prefix}-".Str::upper(Str::substr($color->slug, 0, 6))."-{$size}"),
                'stock' => 0,
                ...($template?->only(['weight_grams', 'height_cm', 'width_cm', 'length_cm']) ?? []),
            ]);
            $created++;
        }

        return back()->with('success', "{$created} tamanho(s) criado(s).");
    }

    public function saveGrid(Request $request, ProductColor $color): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.id' => ['required', 'integer'],
            'rows.*.sku' => ['required', 'string', 'max:40', 'distinct'],
            'rows.*.ean' => ['nullable', 'digits_between:8,14'],
            'rows.*.stock' => ['required', 'integer', 'min:0', 'max:99999'],
            'rows.*.stock_before' => ['required', 'integer', 'min:0'],
            'rows.*.weight_grams' => ['required', 'integer', 'between:50,30000'],
            'rows.*.height_cm' => ['required', 'integer', 'between:1,100'],
            'rows.*.width_cm' => ['required', 'integer', 'between:1,100'],
            'rows.*.length_cm' => ['required', 'integer', 'between:1,100'],
        ], ['rows.*.sku.distinct' => 'SKU repetido.', 'rows.*.ean.digits_between' => 'EAN deve ter de 8 a 14 dígitos.']);

        DB::transaction(function () use ($data, $color, $request) {
            foreach ($data['rows'] as $i => $row) {
                $variant = $color->variants()->findOrFail($row['id']);
                if (Variant::query()->where('sku', $row['sku'])->whereKeyNot($variant->id)->exists()) {
                    throw ValidationException::withMessages(["rows.{$i}.sku" => 'Este SKU já existe em outro produto.']);
                }
                $variant->fill(array_intersect_key($row, array_flip(['sku', 'ean', 'weight_grams', 'height_cm', 'width_cm', 'length_cm'])));
                Audit::save('variant.updated', $variant);

                // Stock moves by the difference typed, so a sale that happened meanwhile is not overwritten.
                $delta = $row['stock'] - $row['stock_before'];
                if ($delta !== 0) {
                    StockController::move($variant, $delta, 'grade', $request->user()?->id);
                }
            }
        });

        return back()->with('success', 'Grade salva.');
    }

    public static function uniqueSku(string $base): string
    {
        $base = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9-]/', '', $base) ?? 'SKU', 34, ''));
        $sku = $base;
        for ($i = 2; Variant::query()->where('sku', $sku)->exists(); $i++) {
            $sku = "{$base}{$i}";
        }

        return $sku;
    }

    private function fill(ProductColor $color, ColorRequest $request): void
    {
        $color->fill([
            'name' => $request->string('name')->toString(),
            'hex' => $request->input('hex'),
            'price_cents' => (int) round((float) $request->input('price') * 100),
            'sale_price_cents' => $request->filled('sale_price') ? (int) round((float) $request->input('sale_price') * 100) : null,
            'position' => $request->input('position', $color->position),
        ]);
    }
}
