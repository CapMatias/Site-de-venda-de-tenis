<?php

namespace App\Data;

/** What the Card Payment Brick sends back after tokenizing in the browser — never the card itself. */
final readonly class CardData
{
    public function __construct(
        public string $token,
        public int $installments,
        public string $paymentMethodId,
        public ?string $issuerId,
    ) {}
}
