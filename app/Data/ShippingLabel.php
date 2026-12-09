<?php

namespace App\Data;

final readonly class ShippingLabel
{
    public function __construct(
        public string $labelId,
        public ?string $trackingCode,
        public ?string $labelUrl,
    ) {}
}
