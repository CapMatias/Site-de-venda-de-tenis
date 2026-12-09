<?php

namespace App\Services\Catalog;

use App\Enums\Gender;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\Variant;
use XMLWriter;

/** Google Merchant Center feed (docs/03 §3.12): one item per size, grouped by product. */
class GoogleShoppingFeed
{
    private const NS = 'http://base.google.com/ns/1.0';

    private const FALLBACK_CATEGORY = '187'; // Apparel & Accessories > Shoes

    public function __construct(private ProductPresenter $presenter) {}

    public function xml(): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', self::NS);
        $xml->startElement('channel');
        $xml->writeElement('title', (string) config('brand.name'));
        $xml->writeElement('link', url('/'));
        $xml->writeElement('description', (string) config('brand.tagline'));

        Product::query()->active()->with(['brand', 'category', 'colors.images', 'colors.variants'])->lazy(100)
            ->each(function (Product $product) use ($xml) {
                foreach ($product->colors as $color) {
                    foreach ($color->variants as $variant) {
                        $this->item($xml, $product, $color, $variant);
                    }
                }
            });

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function item(XMLWriter $xml, Product $product, ProductColor $color, Variant $variant): void
    {
        $image = $color->images->first()?->url();
        $description = trim(html_entity_decode(strip_tags((string) $product->description))) ?: $product->name;

        $fields = [
            'id' => $variant->sku,
            'item_group_id' => $product->reference ?: "P{$product->id}",
            'title' => mb_substr("{$product->name} {$color->name} - Tamanho {$variant->size}", 0, 150),
            'description' => mb_substr($description, 0, 5000),
            'link' => url($this->presenter->url($product, $color)),
            'image_link' => $image ? url($image) : null,
            'condition' => 'new',
            'availability' => $variant->available() > 0 ? 'in_stock' : 'out_of_stock',
            'price' => $this->money($color->price_cents),
            'sale_price' => $color->sale_price_cents !== null ? $this->money($color->sale_price_cents) : null,
            'brand' => $product->brand?->name,
            'gtin' => $variant->ean ?: null,
            'identifier_exists' => $variant->ean ? null : 'no',
            'gender' => match ($product->gender) {
                Gender::Male => 'male',
                Gender::Female => 'female',
                default => 'unisex',
            },
            'age_group' => $product->gender === Gender::Kids ? 'kids' : 'adult',
            'color' => $color->name,
            'size' => (string) $variant->size,
            'size_system' => 'BR',
            'google_product_category' => $product->google_category ?: self::FALLBACK_CATEGORY,
            'product_type' => $product->category?->name,
        ];

        $xml->startElement('item');
        foreach (array_filter($fields, fn ($value) => $value !== null && $value !== '') as $name => $value) {
            $xml->writeElementNs('g', $name, null, (string) $value);
        }
        $xml->endElement();
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '').' BRL';
    }
}
