<?php

/*
|--------------------------------------------------------------------------
| Brand data
|--------------------------------------------------------------------------
| Single source for brand placeholders (see CLAUDE.md). Replace the {{...}}
| values when the client defines them; nothing else in the code changes.
*/

return [

    'name' => env('APP_NAME', '{{NOME_DA_MARCA}}'),

    'tagline' => 'Tênis para cada passo.',

    'legal' => [
        'company_name' => env('BRAND_COMPANY_NAME', '{{RAZAO_SOCIAL}}'),
        'cnpj' => env('BRAND_CNPJ', '{{CNPJ}}'),
        'address' => env('BRAND_ADDRESS', '{{ENDERECO}}'),
    ],

    'contact' => [
        'email' => env('BRAND_SAC_EMAIL', '{{EMAIL_SAC}}'),
        // Digits only, with country code (e.g. 5511999999999). Used by the WhatsApp button.
        'whatsapp' => env('BRAND_SAC_WHATSAPP', '{{WHATSAPP_SAC}}'),
        'hours' => 'Seg. a sex., 9h às 18h',
    ],

    'social' => [
        'instagram' => env('BRAND_INSTAGRAM_URL'),
        'tiktok' => env('BRAND_TIKTOK_URL'),
        'youtube' => env('BRAND_YOUTUBE_URL'),
    ],

    // Rotating messages in the header top bar (editable in the admin panel in Phase 6).
    'announcements' => [
        'Frete grátis nas compras acima de R$ 299',
        '5% OFF pagando no Pix',
        'Até 10x sem juros no cartão',
    ],

];
