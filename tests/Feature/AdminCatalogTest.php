<?php

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\StockMovement;
use App\Models\Variant;
use App\Support\HtmlSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('sanitizes product descriptions', function () {
    $html = '<p onclick="x()">Bom <strong>tênis</strong><script>alert(1)</script></p><a href="javascript:alert(1)">a</a><a href="https://x.com">b</a><div><img src=x onerror=y>texto</div>';

    expect(HtmlSanitizer::clean($html))
        ->toBe('<p>Bom <strong>tênis</strong></p><a>a</a><a href="https://x.com" rel="noopener nofollow">b</a>texto')
        ->and(HtmlSanitizer::clean('<p> </p>'))->toBeNull();
});

it('creates and edits a product with audit, keeping viewers read-only', function () {
    $admin = staffUser('Gerente');
    $brand = Brand::factory()->create();
    $category = Category::factory()->create();
    $payload = ['name' => 'Tênis Teste Run', 'brand_id' => $brand->id, 'category_id' => $category->id, 'gender' => 'unisex',
        'description' => '<p>Leve<script>x</script></p>', 'specs' => [['key' => 'Drop', 'value' => '8 mm']], 'is_active' => true];

    asStaff($this, staffUser('Atendimento'))->post('/admin/produtos', $payload)->assertForbidden();
    asStaff($this, $admin)->post('/admin/produtos', $payload)->assertSessionHasNoErrors();

    $product = Product::query()->where('name', 'Tênis Teste Run')->sole();
    expect($product->slug)->toBe('tenis-teste-run')
        ->and($product->description)->toBe('<p>Leve</p>')
        ->and($product->specs)->toBe(['Drop' => '8 mm']);

    asStaff($this, $admin)->put("/admin/produtos/{$product->id}", [...$payload, 'name' => 'Tênis Teste Run 2'])->assertSessionHasNoErrors();
    $log = AuditLog::query()->where('action', 'product.updated')->sole();
    expect($log->before['name'])->toBe('Tênis Teste Run')->and($log->after['name'])->toBe('Tênis Teste Run 2');
});

it('manages colours, photos and the size grid', function () {
    Storage::fake('public');
    $admin = staffUser();
    $product = Product::factory()->create(['reference' => 'TR100']);

    asStaff($this, $admin)->post("/admin/produtos/{$product->id}/cores", ['name' => 'Azul', 'hex' => '#0000ff', 'price' => '399.90', 'sale_price' => '450'])
        ->assertSessionHasErrors('sale_price');
    asStaff($this, $admin)->post("/admin/produtos/{$product->id}/cores", ['name' => 'Azul', 'hex' => '#0000ff', 'price' => '399.90', 'sale_price' => '349.90'])
        ->assertSessionHasNoErrors();
    $color = $product->colors()->sole();
    expect($color->price_cents)->toBe(39990)->and($color->sale_price_cents)->toBe(34990);

    asStaff($this, $admin)->post("/admin/cores/{$color->id}/fotos", ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])->assertSessionHasNoErrors();
    [$first, $second] = $color->images()->orderBy('position')->get()->all();
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $first->path));
    asStaff($this, $admin)->put("/admin/fotos/{$second->id}", ['move' => 'up']);
    expect($color->images()->orderBy('position')->first()->id)->toBe($second->id);

    asStaff($this, $admin)->post("/admin/cores/{$color->id}/grade", ['from' => 38, 'to' => 40])->assertSessionHasNoErrors();
    $variants = $color->variants()->orderBy('size')->get();
    expect($variants->pluck('size')->all())->toBe(['38', '39', '40'])->and($variants[0]->sku)->toStartWith('TR100-AZUL-38');

    // Stock changed meanwhile (0 → 4): the grid applies only the typed difference (+10).
    Variant::query()->whereKey($variants[0]->id)->update(['stock' => 4]);
    $rows = $variants->map(fn (Variant $v) => [...$v->only(['id', 'sku', 'ean', 'weight_grams', 'height_cm', 'width_cm', 'length_cm']), 'stock' => 10, 'stock_before' => 0])->all();
    asStaff($this, $admin)->put("/admin/cores/{$color->id}/grade", ['rows' => $rows])->assertSessionHasNoErrors();

    expect($variants[0]->fresh()->stock)->toBe(14)
        ->and(StockMovement::query()->where('variant_id', $variants[0]->id)->where('reason', 'grade')->value('delta'))->toBe(10);
});

it('exports and imports prices and stock by SKU', function () {
    $admin = staffUser();
    $color = ProductColor::factory()->create(['price_cents' => 30000, 'sale_price_cents' => null]);
    $variant = Variant::factory()->create(['product_color_id' => $color->id, 'sku' => 'ABC-40', 'stock' => 2, 'reserved' => 0]);

    $csv = asStaff($this, $admin)->get('/admin/produtos/exportar')->assertOk()->streamedContent();
    expect($csv)->toContain('ABC-40')->toContain('300,00');

    $file = UploadedFile::fake()->createWithContent('import.csv', "sku;preco;preco_promocional;estoque\nABC-40;299,90;249,90;7\nNAO-EXISTE;1;;1\n");
    asStaff($this, $admin)->post('/admin/produtos/importar', ['file' => $file])->assertSessionHas('error');

    expect($color->fresh()->price_cents)->toBe(29990)
        ->and($color->fresh()->sale_price_cents)->toBe(24990)
        ->and($variant->fresh()->stock)->toBe(7);
});

it('adjusts stock with a reason and keeps the history', function () {
    $user = staffUser('Estoque');
    $variant = Variant::factory()->create(['stock' => 3, 'reserved' => 0]);

    asStaff($this, $user)->post("/admin/estoque/{$variant->id}", ['delta' => -5, 'reason' => 'avaria'])->assertSessionHasNoErrors();

    expect($variant->fresh()->stock)->toBe(0); // never negative
    asStaff($this, $user)->getJson("/admin/estoque/{$variant->id}/historico")->assertJsonPath('0.delta', -3);
    asStaff($this, staffUser('Marketing'))->post("/admin/estoque/{$variant->id}", ['delta' => 1, 'reason' => 'entrada'])->assertForbidden();
});
