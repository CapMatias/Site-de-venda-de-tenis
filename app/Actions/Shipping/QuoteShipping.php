<?php

namespace App\Actions\Shipping;

use App\Contracts\ShippingProvider;
use App\Data\Package;
use App\Data\ShippingEstimate;
use App\Data\ShippingQuote;
use App\Enums\ShippingService;
use App\Exceptions\ShippingUnavailable;
use App\Models\Variant;
use App\Services\Settings;
use App\Services\Shipping\PackageBuilder;
use App\Support\CepRegion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * PAC and SEDEX for a CEP with the store rules on top of the carrier price (docs/05 §5.1):
 * handling days, extra margin, free shipping, and the contingency table when the API fails.
 * Always computed on the server; the browser only shows the result.
 */
class QuoteShipping
{
    public function __construct(
        private ShippingProvider $provider,
        private PackageBuilder $packages,
        private Settings $settings,
    ) {}

    /**
     * @param  iterable<array{variant: Variant, quantity: int}>  $items
     * @param  int  $subtotalCents  items total, also the declared value
     * @param  int  $discountCents  coupon discount (free shipping looks at subtotal − discount)
     */
    public function __invoke(string $cep, iterable $items, int $subtotalCents, int $discountCents = 0, bool $freeShippingCoupon = false): ShippingEstimate
    {
        $cep = (string) preg_replace('/\D/', '', $cep);
        $packages = $this->packages->build($items);
        if ($packages === [] || strlen($cep) !== 8) {
            return new ShippingEstimate([]);
        }

        $state = CepRegion::state($cep);
        $fallback = false;

        try {
            $quotes = $this->carrierQuotes($cep, $packages, $subtotalCents);
        } catch (ShippingUnavailable $e) {
            Log::warning('Shipping API unavailable, using the contingency table.', [
                'provider' => config('services.shipping.provider'),
                'error' => $e->getMessage(),
            ]);
            $quotes = $this->contingency($state);
            $fallback = true;
        }

        $free = $freeShippingCoupon || $this->qualifiesForFreeShipping($subtotalCents - $discountCents, $state);
        $extraCents = $this->settings->int('shipping_extra_cents');
        $extraPercent = $this->settings->int('shipping_extra_percent');
        $handlingDays = $this->settings->int('handling_days');

        $quotes = array_map(fn (ShippingQuote $quote) => new ShippingQuote(
            $quote->service,
            $free && $quote->service === ShippingService::Pac
                ? 0
                : $quote->priceCents + $extraCents + intdiv($quote->priceCents * $extraPercent, 100),
            $quote->days + $handlingDays,
        ), $quotes);
        usort($quotes, fn (ShippingQuote $a, ShippingQuote $b) => $a->priceCents <=> $b->priceCents);

        return new ShippingEstimate($quotes, $fallback);
    }

    public function qualifiesForFreeShipping(int $goodsCents, ?string $state): bool
    {
        $min = $this->settings->int('free_shipping_min_cents');
        $states = (array) $this->settings->get('free_shipping_states', []);

        return $min > 0 && $goodsCents >= $min && ($states === [] || in_array($state, $states, true));
    }

    /**
     * Carrier price, cached 1 h per CEP + packages + declared value.
     *
     * @param  list<Package>  $packages
     * @return list<ShippingQuote>
     */
    private function carrierQuotes(string $cep, array $packages, int $declaredCents): array
    {
        $key = sprintf('shipping:%s:%s:%s', config('services.shipping.provider'), $cep, md5((string) json_encode([$packages, $declaredCents])));

        return Cache::remember($key, now()->addHour(), fn () => $this->provider->quote($cep, $packages, $declaredCents));
    }

    /** @return list<ShippingQuote> */
    private function contingency(?string $state): array
    {
        /** @var array<string, array{pac: array{int, int}, sedex: array{int, int}}> $table */
        $table = (array) $this->settings->get('shipping_contingency', []);
        $row = $table[$state ?? 'default'] ?? $table['default'];

        return [
            new ShippingQuote(ShippingService::Pac, $row['pac'][0], $row['pac'][1]),
            new ShippingQuote(ShippingService::Sedex, $row['sedex'][0], $row['sedex'][1]),
        ];
    }
}
