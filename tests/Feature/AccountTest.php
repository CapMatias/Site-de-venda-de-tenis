<?php

use App\Models\Address;
use App\Models\Product;
use App\Models\User;
use App\Support\Cpf;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

// --- CPF

it('validates CPF check digits', function (string $cpf, bool $valid) {
    expect(Cpf::isValid($cpf))->toBe($valid);
})->with([
    ['529.982.247-25', true],
    ['52998224725', true],
    ['529.982.247-24', false],
    ['111.111.111-11', false],
    ['123', false],
]);

it('masks CPF for logs', function () {
    expect(Cpf::mask('52998224725'))->toBe('***.982.247-**');
});

// --- CEP (docs/03 §3.8)

it('looks up a CEP on ViaCEP', function () {
    Http::fake(['viacep.com.br/*' => Http::response(['logradouro' => 'Praça da Sé', 'bairro' => 'Sé', 'localidade' => 'São Paulo', 'uf' => 'SP', 'ibge' => '3550308'])]);

    $this->getJson('/cep/01001-000')->assertOk()->assertJson([
        'cep' => '01001000', 'street' => 'Praça da Sé', 'city' => 'São Paulo', 'state' => 'SP', 'ibge_code' => '3550308', 'generic' => false,
    ]);
});

it('falls back to BrasilAPI when ViaCEP fails and caches the result', function () {
    Http::fake([
        'viacep.com.br/*' => Http::response('erro', 500),
        'brasilapi.com.br/*' => Http::response(['street' => '', 'neighborhood' => '', 'city' => 'Pirapora do Bom Jesus', 'state' => 'SP']),
    ]);

    $this->getJson('/cep/06550000')->assertOk()->assertJson(['city' => 'Pirapora do Bom Jesus', 'generic' => true]);
    $this->getJson('/cep/06550000')->assertOk();

    Http::assertSentCount(2); // second request served from cache
});

it('answers 404 for an unknown CEP', function () {
    Http::fake(['viacep.com.br/*' => Http::response(['erro' => 'true'])]);

    $this->getJson('/cep/99999999')->assertNotFound()->assertJson(['message' => 'CEP não encontrado.']);
});

it('answers 503 when every provider is down', function () {
    Http::fake(['*' => Http::response('', 500)]);

    $this->getJson('/cep/12345678')->assertStatus(503);
});

// --- Addresses (owner only)

function addressData(array $overrides = []): array
{
    return ['recipient' => 'Ana Souza', 'cep' => '01001-000', 'street' => 'Praça da Sé', 'number' => '100', 'neighborhood' => 'Sé', 'city' => 'São Paulo', 'state' => 'sp', ...$overrides];
}

it('keeps exactly one default address', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/conta/enderecos', addressData())->assertSessionHasNoErrors();
    $this->actingAs($user)->post('/conta/enderecos', addressData(['number' => '200', 'is_default' => true]));

    $addresses = $user->addresses()->orderBy('id')->get();
    expect($addresses->pluck('is_default')->all())->toBe([false, true])
        ->and($addresses[0]->cep)->toBe('01001000')
        ->and($addresses[0]->state)->toBe('SP');

    $this->actingAs($user)->delete("/conta/enderecos/{$addresses[1]->id}");
    expect($addresses[0]->fresh()->is_default)->toBeTrue();
});

it('forbids touching another customer address', function () {
    $owner = User::factory()->create();
    $address = Address::query()->create(['user_id' => $owner->id, ...addressData(['cep' => '01001000', 'state' => 'SP'])]);

    $intruder = User::factory()->create();
    $this->actingAs($intruder)->put("/conta/enderecos/{$address->id}", addressData())->assertForbidden();
    $this->actingAs($intruder)->delete("/conta/enderecos/{$address->id}")->assertForbidden();

    expect($address->fresh())->not->toBeNull();
});

// --- Wishlist (docs/03 §3.10)

it('toggles a product in the wishlist', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($user)->post("/favoritos/{$product->slug}");
    expect($user->wishlists()->count())->toBe(1);

    $this->actingAs($user)->post("/favoritos/{$product->slug}");
    expect($user->wishlists()->count())->toBe(0);
});

it('sends guests to login and adds the product right after', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $this->post("/favoritos/{$product->slug}")->assertRedirect('/login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect("/produto/{$product->slug}");

    expect($user->wishlists()->pluck('product_id')->all())->toBe([$product->id]);
});

// --- Google (docs/03 §3.7)

function fakeGoogle(string $id, string $email, bool $verified = true): void
{
    config(['services.google.client_id' => 'test-client']);
    $google = (new GoogleUser)->map(['id' => $id, 'name' => 'Bia Lima', 'email' => $email]);
    $google->user = ['email_verified' => $verified];
    Socialite::shouldReceive('driver->user')->andReturn($google);
}

it('creates a verified account from Google and logs in', function () {
    fakeGoogle('g-123', 'Bia@Example.com');

    $this->get('/auth/google/callback')->assertRedirect('/conta');

    $user = User::query()->firstOrFail();
    expect($user->google_id)->toBe('g-123')
        ->and($user->email)->toBe('bia@example.com')
        ->and($user->password)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('links Google to an existing account with the same verified e-mail', function () {
    $existing = User::factory()->create(['email' => 'bia@example.com']);
    fakeGoogle('g-456', 'bia@example.com');

    $this->get('/auth/google/callback');

    expect($existing->fresh()->google_id)->toBe('g-456')->and(User::query()->count())->toBe(1);
});

it('refuses unverified Google e-mails', function () {
    User::factory()->create(['email' => 'bia@example.com']);
    fakeGoogle('g-789', 'bia@example.com', verified: false);

    $this->get('/auth/google/callback')->assertRedirect('/login');
    $this->assertGuest();
});

it('hides Google login when it is not configured', function () {
    config(['services.google.client_id' => null]);

    $this->get('/auth/google')->assertNotFound();
});
