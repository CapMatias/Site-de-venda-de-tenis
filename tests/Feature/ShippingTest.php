<?php

use App\Actions\Shipping\QuoteShipping;
use App\Data\Package;
use App\Data\ShippingQuote;
use App\Models\Variant;
use App\Services\Settings;
use App\Services\Shipping\PackageBuilder;
use App\Support\CepRegion;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function shoeVariant(array $attributes = []): Variant
{
    return Variant::factory()->create([
        'stock' => 10, 'weight_grams' => 1000, 'height_cm' => 12, 'width_cm' => 20, 'length_cm' => 32, ...$attributes,
    ]);
}

/** @param  list<array<string, mixed>>|null  $rows */
function fakeMelhorEnvio(?array $rows = null, int $status = 200): void
{
    config([
        'services.shipping.provider' => 'melhorenvio',
        'services.shipping.origin_cep' => '01001000',
        'services.melhorenvio.token' => 'test-token',
        'services.melhorenvio.env' => 'sandbox',
    ]);

    Http::fake(['sandbox.melhorenvio.com.br/*' => Http::response($rows ?? [
        ['id' => 1, 'name' => 'PAC', 'custom_price' => '24.90', 'custom_delivery_time' => 6, 'company' => ['name' => 'Correios']],
        ['id' => 2, 'name' => 'SEDEX', 'custom_price' => '39.90', 'custom_delivery_time' => 2, 'company' => ['name' => 'Correios']],
        ['id' => 3, 'name' => '.Package', 'custom_price' => '19.00', 'custom_delivery_time' => 5, 'company' => ['name' => 'Jadlog']],
    ], $status)]);
}

/** @param  list<ShippingQuote>  $quotes */
function quoteSummary(array $quotes): array
{
    return array_map(fn (ShippingQuote $q) => [$q->service->value, $q->priceCents, $q->days], $quotes);
}

// --- Packages (docs/05 §5.1)

it('packs one pair in its own shoe box', function () {
    $packages = (new PackageBuilder)->build([['variant' => shoeVariant(), 'quantity' => 1]]);

    expect($packages)->toEqual([new Package(1000, 12, 20, 32)]);
});

it('stacks boxes up to the 100 cm side limit and splits the rest', function () {
    $packages = (new PackageBuilder)->build([['variant' => shoeVariant(), 'quantity' => 10]]);

    expect($packages)->toEqual([new Package(8000, 96, 20, 32), new Package(2000, 24, 20, 32)]);
});

it('splits volumes at 30 kg', function () {
    $packages = (new PackageBuilder)->build([['variant' => shoeVariant(['weight_grams' => 7000, 'height_cm' => 5]), 'quantity' => 5]]);

    expect(array_map(fn (Package $p) => $p->weightGrams, $packages))->toBe([28000, 7000]);
});

it('stacks different boxes on the largest footprint and applies the Correios minimums', function () {
    $builder = new PackageBuilder;

    expect($builder->build([
        ['variant' => shoeVariant(), 'quantity' => 1],
        ['variant' => shoeVariant(['weight_grams' => 600, 'height_cm' => 10, 'width_cm' => 18, 'length_cm' => 28]), 'quantity' => 1],
    ]))->toEqual([new Package(1600, 22, 20, 32)])
        ->and($builder->build([
            ['variant' => shoeVariant(['weight_grams' => 200, 'height_cm' => 1, 'width_cm' => 5, 'length_cm' => 10]), 'quantity' => 1],
        ]))->toEqual([new Package(200, 2, 11, 16)]);
});

it('maps a CEP to its state', function (string $cep, ?string $state) {
    expect(CepRegion::state($cep))->toBe($state);
})->with([
    ['01001-000', 'SP'], ['20040020', 'RJ'], ['70040010', 'DF'], ['69900000', 'AC'], ['90010000', 'RS'], ['123', null],
]);

// --- Quotes with the store rules

it('quotes PAC and SEDEX with handling days and caches the carrier answer', function () {
    fakeMelhorEnvio();
    $quote = app(QuoteShipping::class);
    $items = [['variant' => shoeVariant(), 'quantity' => 1]];

    $estimate = $quote('20040-020', $items, 19990);
    $quote('20040-020', $items, 19990);

    expect($estimate->fallback)->toBeFalse()
        ->and(array_map(fn (ShippingQuote $q) => $q->toArray()['text'], $estimate->quotes))->toBe([
            'PAC — R$ 24,90 — até 7 dias úteis',
            'SEDEX — R$ 39,90 — até 3 dias úteis',
        ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-token')
        && $request['from']['postal_code'] === '01001000'
        && $request['to']['postal_code'] === '20040020'
        && $request['services'] === '1,2'
        && $request['volumes'][0]['weight'] == 1
        && $request['volumes'][0]['insurance'] == 199.9);
});

it('gives free PAC from the minimum (after the coupon) and keeps SEDEX paid', function () {
    fakeMelhorEnvio();
    $quote = app(QuoteShipping::class);
    $items = [['variant' => shoeVariant(), 'quantity' => 1]];

    // R$ 350 − R$ 60 of coupon = R$ 290, below R$ 299
    expect(quoteSummary($quote('20040020', $items, 35000, 6000)->quotes)[0])->toBe(['pac', 2490, 7]);

    $estimate = $quote('20040020', $items, 35000);
    expect(quoteSummary($estimate->quotes))->toBe([['pac', 0, 7], ['sedex', 3990, 3]])
        ->and($estimate->pick(null)->toArray()['price'])->toBe('Grátis');
});

it('limits free shipping to the configured states', function () {
    fakeMelhorEnvio();
    app(Settings::class)->set('free_shipping_states', ['SP']);
    $quote = app(QuoteShipping::class);
    $items = [['variant' => shoeVariant(), 'quantity' => 1]];

    expect($quote('20040020', $items, 40000)->quotes[0]->priceCents)->toBe(2490)  // RJ
        ->and($quote('01001000', $items, 40000)->quotes[0]->priceCents)->toBe(0); // SP
});

it('zeroes PAC with a free-shipping coupon and adds the packaging margin to paid services', function () {
    fakeMelhorEnvio();
    app(Settings::class)->set('shipping_extra_cents', 200);
    app(Settings::class)->set('shipping_extra_percent', 10);

    $estimate = app(QuoteShipping::class)('20040020', [['variant' => shoeVariant(), 'quantity' => 1]], 10000, 0, freeShippingCoupon: true);

    expect(quoteSummary($estimate->quotes))->toBe([['pac', 0, 7], ['sedex', 3990 + 200 + 399, 3]]);
});

it('ignores services the carrier says are unavailable', function () {
    fakeMelhorEnvio([
        ['id' => 1, 'name' => 'PAC', 'error' => 'Serviço indisponível para o trecho.'],
        ['id' => 2, 'name' => 'SEDEX', 'custom_price' => '41.00', 'custom_delivery_time' => 3],
    ]);

    $estimate = app(QuoteShipping::class)('20040020', [['variant' => shoeVariant(), 'quantity' => 1]], 10000);

    expect(quoteSummary($estimate->quotes))->toBe([['sedex', 4100, 4]]);
});

it('falls back to the contingency table when the carrier fails', function () {
    fakeMelhorEnvio(status: 500);

    $estimate = app(QuoteShipping::class)('69900000', [['variant' => shoeVariant(), 'quantity' => 1]], 10000);

    expect($estimate->fallback)->toBeTrue()
        ->and(quoteSummary($estimate->quotes))->toBe([['pac', 4490, 15], ['sedex', 7990, 9]]);
    Http::assertSentCount(2); // one retry
});

it('uses the contingency table when no carrier is configured', function () {
    config(['services.shipping.provider' => 'melhorenvio', 'services.melhorenvio.token' => null]);
    Http::fake();

    $estimate = app(QuoteShipping::class)('01001000', [['variant' => shoeVariant(), 'quantity' => 1]], 10000);

    expect($estimate->fallback)->toBeTrue()
        ->and(quoteSummary($estimate->quotes))->toBe([['pac', 2490, 7], ['sedex', 3990, 4]]);
    Http::assertNothingSent();
});

it('quotes through the official Correios API with a token', function () {
    config([
        'services.shipping.provider' => 'correios',
        'services.shipping.origin_cep' => '01001000',
        'services.correios' => [
            'user' => 'loja', 'access_code' => 'codigo', 'postcard' => '0067', 'contract' => '9912', 'dr' => '72',
            'env' => 'sandbox', 'pac_code' => '03298', 'sedex_code' => '03220',
        ],
    ]);
    Http::fake([
        'apihom.correios.com.br/token/*' => Http::response(['token' => 'tok', 'expiraEm' => now()->addHour()->toIso8601String()]),
        'apihom.correios.com.br/preco/v1/nacional/03298*' => Http::response(['pcFinal' => '22,50']),
        'apihom.correios.com.br/preco/v1/nacional/03220*' => Http::response(['pcFinal' => '1.045,10']),
        'apihom.correios.com.br/prazo/v1/nacional/03298*' => Http::response(['prazoEntrega' => 8]),
        'apihom.correios.com.br/prazo/v1/nacional/03220*' => Http::response(['prazoEntrega' => 2]),
    ]);

    // 10 pairs = 2 volumes: each service is priced per volume and summed.
    $estimate = app(QuoteShipping::class)('69900000', [['variant' => shoeVariant(), 'quantity' => 10]], 10000);

    expect($estimate->fallback)->toBeFalse()
        ->and(quoteSummary($estimate->quotes))->toBe([['pac', 4500, 9], ['sedex', 209020, 3]]);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/preco/v1/nacional/03298')
        && $request->hasHeader('Authorization', 'Bearer tok')
        && $request['psObjeto'] == 8000
        && $request['nuContrato'] == '9912');
    Http::assertSentCount(7); // token + 2 PAC prices + PAC days + 2 SEDEX prices + SEDEX days
});

// --- "Calcular frete" on the product page

it('quotes shipping for a product and remembers the CEP', function () {
    fakeMelhorEnvio();
    $variant = shoeVariant();
    $variant->color->update(['price_cents' => 10000, 'sale_price_cents' => null]); // 2 × R$ 100 stays below free shipping

    $this->getJson("/frete?cep=20040-020&variant_id={$variant->id}&quantity=2")
        ->assertOk()
        ->assertJsonPath('fallback', false)
        ->assertJsonPath('options.0.text', 'PAC — R$ 24,90 — até 7 dias úteis')
        ->assertCookie('cep', '20040020');
});

it('validates the CEP on the product page', function () {
    $this->getJson('/frete?cep=123&variant_id=1')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cep' => 'Digite um CEP válido.']);
});
