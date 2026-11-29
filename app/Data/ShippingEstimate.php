<?php

namespace App\Data;

use App\Enums\ShippingService;

/** Shipping options for a CEP after the store rules; `fallback` = contingency table was used. */
final readonly class ShippingEstimate
{
    /** @param  list<ShippingQuote>  $quotes  cheapest first */
    public function __construct(
        public array $quotes,
        public bool $fallback = false,
    ) {}

    /** The chosen service, or the cheapest option when none was chosen (or it is no longer offered). */
    public function pick(?ShippingService $service): ?ShippingQuote
    {
        foreach ($this->quotes as $quote) {
            if ($quote->service === $service) {
                return $quote;
            }
        }

        return $this->quotes[0] ?? null;
    }

    /** @return array{options: list<array<string, mixed>>, fallback: bool} */
    public function toArray(): array
    {
        return [
            'options' => array_map(fn (ShippingQuote $quote) => $quote->toArray(), $this->quotes),
            'fallback' => $this->fallback,
        ];
    }
}
