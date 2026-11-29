<?php

namespace App\Data;

final readonly class CepResult
{
    public function __construct(
        public string $cep,
        public string $street,
        public string $neighborhood,
        public string $city,
        public string $state,
        public ?string $ibgeCode = null,
    ) {}

    /** City-wide CEP (no street): the shopper types street and neighborhood. */
    public function isGeneric(): bool
    {
        return $this->street === '';
    }

    /** @return array{cep: string, street: string, neighborhood: string, city: string, state: string, ibge_code: string|null, generic: bool} */
    public function toArray(): array
    {
        return [
            'cep' => $this->cep,
            'street' => $this->street,
            'neighborhood' => $this->neighborhood,
            'city' => $this->city,
            'state' => $this->state,
            'ibge_code' => $this->ibgeCode,
            'generic' => $this->isGeneric(),
        ];
    }
}
