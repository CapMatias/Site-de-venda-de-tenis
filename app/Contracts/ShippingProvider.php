<?php

namespace App\Contracts;

use App\Data\Package;
use App\Data\ShippingQuote;
use App\Exceptions\ShippingUnavailable;

/**
 * Carrier behind SHIPPING_PROVIDER=melhorenvio|correios (docs/05 §5.1).
 * createLabel(), track() and createReverseLabel() join this contract in Phases 5–6.
 */
interface ShippingProvider
{
    /**
     * Raw carrier price and days for PAC and SEDEX (store rules are applied by QuoteShipping).
     *
     * @param  list<Package>  $packages
     * @return list<ShippingQuote>
     *
     * @throws ShippingUnavailable
     */
    public function quote(string $toCep, array $packages, int $declaredValueCents): array;
}
