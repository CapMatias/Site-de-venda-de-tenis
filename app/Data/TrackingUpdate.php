<?php

namespace App\Data;

use Illuminate\Support\Carbon;

/** One tracking event from the carrier. */
final readonly class TrackingUpdate
{
    public function __construct(
        public string $description,
        public ?string $location,
        public Carbon $happenedAt,
        public bool $posted = true,
        public bool $delivered = false,
        public ?string $trackingCode = null,
    ) {}
}
