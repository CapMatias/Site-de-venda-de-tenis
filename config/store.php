<?php

/*
|--------------------------------------------------------------------------
| Commercial rules — defaults
|--------------------------------------------------------------------------
| Values here are fallbacks. The admin panel (Phase 6) overrides them in the
| `settings` table, read through App\Services\Settings.
*/

return [

    // Floating WhatsApp button (docs/03 §3.1). Hidden while the number is not a valid one.
    'whatsapp_enabled' => true,
    'whatsapp_number' => preg_match('/^\d{12,13}$/', (string) env('BRAND_SAC_WHATSAPP')) ? env('BRAND_SAC_WHATSAPP') : null,
    'whatsapp_hours_start' => 9,   // Brasília time, Monday to Friday
    'whatsapp_hours_end' => 18,
    'whatsapp_message' => 'Olá! Vim pelo site e gostaria de ajuda.',
    'whatsapp_message_product' => 'Olá! Tenho uma dúvida sobre o {nome} ({cor}) — {url}',
    'whatsapp_message_order' => 'Olá! Preciso de ajuda com o pedido nº {numero}',

    // Loaded in the browser only after cookie consent (docs/08 LGPD).
    'ga4_id' => env('GA4_MEASUREMENT_ID') ?: null,
    'meta_pixel_id' => env('META_PIXEL_ID') ?: null,
    // Bump when the cookie categories or the policy change: everyone is asked again.
    'consent_version' => '2026-12',

    // Version of Terms of use + Privacy policy shown at sign-up. Bump when the texts change.
    'terms_version' => '2026-11-28',

    // Payment (docs/04-pagamentos.md)
    'pix_discount_percent' => 5,
    'pix_expires_minutes' => 30,
    'boleto_due_days' => 3,
    'max_installments' => 10,
    'max_installments_no_interest' => 10,
    'min_installment_cents' => 3000,

    // Catalog / cart
    'max_quantity_per_item' => 5,
    'low_stock_threshold' => 3, // "Últimas unidades" on the product page
    'products_per_page' => 24,

    // Shipping (docs/05-frete-e-pedidos.md)
    'free_shipping_min_cents' => 29900,
    // Exchanges and returns (docs/05 §5.5), days after delivery
    'regret_days' => 7,     // CDC art. 49 — approved automatically
    'exchange_days' => 30,
    'defect_days' => 90,    // CDC art. 26

    // Internal alerts (new paid order, chargeback, low stock, webhook failure)
    'alerts_email' => env('STORE_ALERTS_EMAIL', env('BRAND_SAC_EMAIL')),

    'handling_days' => 1,           // added to the carrier's days (separação)
    'shipping_extra_cents' => 0,    // packaging margin per order
    'shipping_extra_percent' => 0,
    'free_shipping_states' => [],   // empty = whole country; e.g. ['SP', 'RJ']

    // Used when the carrier API fails (orders.shipping_fallback = true). UF => [cents, business days].
    'shipping_contingency' => [
        ...array_fill_keys(['SP', 'RJ', 'MG', 'ES'], ['pac' => [2490, 6], 'sedex' => [3990, 3]]),
        ...array_fill_keys(['PR', 'SC', 'RS'], ['pac' => [2790, 7], 'sedex' => [4490, 4]]),
        ...array_fill_keys(['DF', 'GO', 'MT', 'MS'], ['pac' => [3290, 9], 'sedex' => [5490, 5]]),
        ...array_fill_keys(['BA', 'SE', 'AL', 'PE', 'PB', 'RN', 'CE', 'PI', 'MA'], ['pac' => [3790, 11], 'sedex' => [6490, 6]]),
        ...array_fill_keys(['PA', 'AP', 'AM', 'RR', 'AC', 'RO', 'TO'], ['pac' => [4490, 14], 'sedex' => [7990, 8]]),
        'default' => ['pac' => [4490, 14], 'sedex' => [7990, 8]],
    ],

];
