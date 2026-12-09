<?php

namespace App\Data;

use App\Models\Order;

/** Buyer data sent to the gateway (also used by its antifraud). */
final readonly class Payer
{
    /** @param  array{zip_code: string, street_name: string, street_number: string, neighborhood: string, city: string, federal_unit: string}  $address */
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $cpf,
        public string $phone,
        public array $address,
    ) {}

    public static function fromOrder(Order $order): self
    {
        $user = $order->user;
        $names = preg_split('/\s+/', trim($user->name)) ?: [$user->name];
        $address = $order->shipping_address;

        return new self(
            firstName: (string) array_shift($names),
            lastName: implode(' ', $names),
            email: $user->email,
            cpf: (string) $user->cpf,
            phone: (string) $user->phone,
            address: [
                'zip_code' => (string) $address['cep'],
                'street_name' => (string) $address['street'],
                'street_number' => (string) ($address['number'] ?: 'S/N'),
                'neighborhood' => (string) $address['neighborhood'],
                'city' => (string) $address['city'],
                'federal_unit' => (string) $address['state'],
            ],
        );
    }
}
