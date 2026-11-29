<?php

// E-mail texts (docs/05 §5.7). Editable without touching code.
return [
    'greeting' => 'Olá!',
    'welcome' => [
        'subject' => 'Boas-vindas à :brand',
    ],
    'verify' => [
        'subject' => 'Confirme seu e-mail',
        'intro' => 'Falta pouco! Clique no botão abaixo para confirmar seu e-mail e ativar sua conta.',
        'action' => 'Confirmar e-mail',
        'outro' => 'Se você não criou uma conta, ignore esta mensagem.',
    ],
    'reset' => [
        'subject' => 'Criar uma nova senha',
        'intro' => 'Recebemos um pedido para trocar a senha da sua conta.',
        'action' => 'Criar nova senha',
        'expires' => 'Este link vale por :count minutos e só pode ser usado uma vez.',
        'outro' => 'Se não foi você, ignore este e-mail: sua senha continua a mesma.',
    ],
];
