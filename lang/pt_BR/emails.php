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
    'order' => [
        'received' => 'Recebemos seu pedido #:number',
        'declined' => 'Pagamento não aprovado no pedido #:number',
        'pix_reminder' => 'Seu Pix do pedido #:number expira em breve',
        'boleto_reminder' => 'Seu boleto do pedido #:number vence amanhã',
        'paid' => 'Pagamento aprovado: pedido #:number',
        'canceled' => 'Pedido #:number cancelado',
        'shipped' => 'Seu pedido #:number foi enviado',
        'delivered' => 'Pedido #:number entregue',
        'review_invite' => 'O que você achou dos seus tênis?',
        'refunded' => 'Estorno realizado no pedido #:number',
    ],
    'return' => [
        'requested' => 'Recebemos sua solicitação de :type',
        'approved' => 'Sua solicitação de :type foi aprovada',
        'rejected' => 'Sua solicitação de :type não foi aprovada',
        'completed' => 'Sua solicitação de :type foi concluída',
    ],
    'back_in_stock' => 'Voltou ao estoque: :product',
    'abandoned_cart' => [
        1 => 'Esqueceu alguma coisa no carrinho?',
        2 => 'Seus tênis ainda estão no carrinho',
    ],
];
