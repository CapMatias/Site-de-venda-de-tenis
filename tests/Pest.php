<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Middleware\EnsureStaff;
use App\Models\Order;
use App\Models\ProductColor;
use App\Models\User;
use App\Models\Variant;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/** Staff member with the given role and confirmed 2FA (secret JBSWY3DPEHPK3PXP). */
function staffUser(string $role = 'Administrador'): User
{
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->forceFill(['is_staff' => true, 'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()->startOfSecond()])->save();
    $user->assignRole($role);

    return $user;
}

/** Logged in as staff that already passed the 2FA challenge in this session. */
function asStaff(TestCase $test, User $user): TestCase
{
    return $test->actingAs($user)->withSession([EnsureStaff::SESSION_KEY => $user->two_factor_confirmed_at?->timestamp]);
}

/** One pair of R$ 100,00 (stock already lowered by the sale when paid). */
function adminOrder(OrderStatus $status = OrderStatus::Paid, array $attributes = []): Order
{
    $color = ProductColor::factory()->create(['price_cents' => 10000, 'sale_price_cents' => null]);
    $variant = Variant::factory()->create(['product_color_id' => $color->id, 'stock' => 5, 'reserved' => 0, 'size' => '40']);
    $user = User::factory()->create(['phone' => '11912345678']);
    $order = Order::query()->create([
        'number' => (string) fake()->unique()->numberBetween(300000, 999999),
        'user_id' => $user->id,
        'status' => $status,
        'shipping_address' => ['recipient' => 'Ana', 'cep' => '20040020', 'street' => 'Av. Rio Branco', 'number' => '1', 'complement' => null,
            'neighborhood' => 'Centro', 'city' => 'Rio de Janeiro', 'state' => 'RJ', 'ibge_code' => null],
        'shipping_service' => 'pac', 'shipping_cents' => 0, 'shipping_days' => 7,
        'subtotal_cents' => 10000, 'total_cents' => 10000,
        ...$attributes,
    ]);
    $order->items()->create(['variant_id' => $variant->id, 'product_name' => 'Tênis Teste', 'color_name' => 'Preto', 'size' => '40', 'sku' => 'SKU-'.$order->id, 'unit_cents' => 10000, 'quantity' => 1]);
    $order->payments()->create([
        'provider' => 'mercadopago', 'provider_id' => 'mp-'.$order->id, 'method' => PaymentMethod::Pix,
        'status' => $status === OrderStatus::PendingPayment ? PaymentStatus::Pending : PaymentStatus::Approved,
        'amount_cents' => 10000, 'installments' => 1,
    ]);

    return $order;
}
