<?php

/*
| Simple search tuning (docs/03 §3.4). Accents are already ignored by the
| utf8mb4_unicode_ci collation ("tenis" matches "tênis").
*/

return [

    // Words that match every product in a sneaker-only store: ignored when ranking.
    'stopwords' => ['tenis', 'tênis', 'de', 'da', 'do', 'para', 'com', 'o', 'a', 'e'],

    // term => extra words searched together with it
    'synonyms' => [
        'corrida' => ['run', 'running'],
        'caminhada' => ['walk'],
        'treino' => ['train', 'academia', 'musculação'],
        'casual' => ['street'],
        'infantil' => ['kids', 'criança'],
        'crianca' => ['infantil', 'kids'],
    ],

    'popular_fallback' => ['corrida', 'casual', 'infantil', 'treino'],

];
