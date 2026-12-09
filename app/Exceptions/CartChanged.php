<?php

namespace App\Exceptions;

use RuntimeException;

/** Price, stock or coupon changed since the customer last saw the cart; the message is shown as is. */
class CartChanged extends RuntimeException
{
    public function __construct(string $message = 'Alguns itens do seu carrinho mudaram. Confira antes de continuar.')
    {
        parent::__construct($message);
    }
}
