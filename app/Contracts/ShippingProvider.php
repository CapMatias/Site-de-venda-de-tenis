<?php

namespace App\Contracts;

use App\Data\Package;
use App\Data\ShippingLabel;
use App\Data\ShippingQuote;
use App\Data\TrackingUpdate;
use App\Exceptions\ShippingUnavailable;
use App\Models\Order;
use App\Models\ReturnRequest;

/**
 * Carrier behind SHIPPING_PROVIDER=melhorenvio|correios (docs/05 §5.1).
 * createLabel() joins this contract with the admin labels in Phase 6.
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

    /**
     * Tracking events, oldest first. $reference: Correios tracking code or Melhor Envio label id.
     *
     * @return list<TrackingUpdate>
     *
     * @throws ShippingUnavailable
     */
    public function track(string $reference): array;

    /**
     * Reverse label paid by the store for an approved exchange/return (docs/05 §5.5).
     *
     * @throws ShippingUnavailable
     */
    public function createReverseLabel(ReturnRequest $return): ShippingLabel;

    /**
     * Buys and generates the outbound label (store → customer). Tracking arrives later via track().
     *
     * @throws ShippingUnavailable
     */
    public function createLabel(Order $order): ShippingLabel;

    /**
     * One printable PDF with several labels.
     *
     * @param  list<string>  $labelIds
     *
     * @throws ShippingUnavailable
     */
    public function printLabels(array $labelIds): string;
}
