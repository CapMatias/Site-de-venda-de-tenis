<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders the store home with brand data shared', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Store/Home')
            ->where('brand.name', config('brand.name'))
            ->has('brand.legal.cnpj')
            ->has('brand.contact.whatsapp')
        );
});

it('serves the interface in Brazilian Portuguese', function () {
    expect(app()->getLocale())->toBe('pt_BR')
        ->and(__('validation.required', ['attribute' => 'nome']))->toContain('obrigatório');
});
