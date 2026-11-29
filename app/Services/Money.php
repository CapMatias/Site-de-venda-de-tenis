<?php

namespace App\Services;

/**
 * Money is always integer cents. This is the single place that formats BRL,
 * computes installments and the Pix price — the front end receives the results ready.
 */
class Money
{
    /** 12345 → "R$ 123,45" */
    public static function format(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';

        return $sign.'R$ '.number_format(abs($cents) / 100, 2, ',', '.');
    }

    /** Pix discount in cents, rounded down (docs/04 "arredondar para baixo"). Applies to (subtotal − coupon), never to shipping. */
    public static function pixDiscount(int $cents, ?int $percent = null): int
    {
        $percent ??= app(Settings::class)->int('pix_discount_percent');

        return intdiv(max(0, $cents) * max(0, $percent), 100);
    }

    public static function pixPrice(int $cents, ?int $percent = null): int
    {
        return $cents - self::pixDiscount($cents, $percent);
    }

    /**
     * Interest-free installments: min(max_no_interest, floor(total / min_installment)), at least 1.
     *
     * @return array{count: int, value_cents: int}
     */
    public static function installments(int $totalCents, ?int $maxNoInterest = null, ?int $minInstallmentCents = null): array
    {
        $settings = app(Settings::class);
        $maxNoInterest ??= $settings->int('max_installments_no_interest');
        $minInstallmentCents ??= $settings->int('min_installment_cents');

        $count = $minInstallmentCents > 0 ? intdiv($totalCents, $minInstallmentCents) : $maxNoInterest;
        $count = max(1, min($maxNoInterest, $count));

        // Round each installment up so n × value never shows less than the total.
        return ['count' => $count, 'value_cents' => (int) ceil($totalCents / $count)];
    }

    /**
     * Installment table 1x…Nx for "ver parcelas".
     *
     * @return list<array{count: int, value: string}>
     */
    public static function installmentTable(int $totalCents): array
    {
        $max = self::installments($totalCents)['count'];

        return array_map(
            fn (int $n) => ['count' => $n, 'value' => self::format((int) ceil($totalCents / $n))],
            range(1, $max),
        );
    }

    /**
     * Everything a price block needs, ready to render.
     *
     * @return array<string, int|string|null>
     */
    public static function present(int $priceCents, ?int $listPriceCents = null): array
    {
        $hasDiscount = $listPriceCents !== null && $listPriceCents > $priceCents;
        $installments = self::installments($priceCents);
        $pix = self::pixPrice($priceCents);

        return [
            'cents' => $priceCents,
            'formatted' => self::format($priceCents),
            'list_cents' => $hasDiscount ? $listPriceCents : null,
            'list_formatted' => $hasDiscount ? self::format($listPriceCents) : null,
            'discount_percent' => $hasDiscount ? (int) round(100 - $priceCents * 100 / $listPriceCents) : null,
            'pix_cents' => $pix,
            'pix_formatted' => self::format($pix),
            'pix_percent' => app(Settings::class)->int('pix_discount_percent'),
            'installments' => $installments['count'],
            'installment_formatted' => self::format($installments['value_cents']),
        ];
    }
}
