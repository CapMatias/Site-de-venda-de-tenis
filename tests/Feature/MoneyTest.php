<?php

use App\Services\Money;

it('formats cents as BRL', function (int $cents, string $expected) {
    expect(Money::format($cents))->toBe($expected);
})->with([
    [0, 'R$ 0,00'],
    [5, 'R$ 0,05'],
    [12345, 'R$ 123,45'],
    [123456789, 'R$ 1.234.567,89'],
    [-2990, '-R$ 29,90'],
]);

it('rounds the Pix discount down', function () {
    // 5% of R$ 299,99 = 1499,95 cents → 1499
    expect(Money::pixDiscount(29999, 5))->toBe(1499)
        ->and(Money::pixPrice(29999, 5))->toBe(28500)
        ->and(Money::pixPrice(10000, 0))->toBe(10000);
});

it('limits installments by the minimum installment value', function (int $total, int $count, int $value) {
    expect(Money::installments($total, 10, 3000))->toBe(['count' => $count, 'value_cents' => $value]);
})->with([
    'below the minimum pays 1x' => [2500, 1, 2500],
    'exactly two minimums' => [6000, 2, 3000],
    'caps at 10x' => [99990, 10, 9999],
    'rounds each installment up' => [29999, 9, 3334],
]);

it('builds the installment table up to the allowed count', function () {
    $table = Money::installmentTable(9000); // defaults: 10x, min R$ 30 → 3x

    expect($table)->toHaveCount(3)
        ->and($table[2])->toBe(['count' => 3, 'value' => 'R$ 30,00']);
});
