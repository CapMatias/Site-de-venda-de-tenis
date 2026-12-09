<?php

namespace App\Exceptions;

use RuntimeException;

/** Gateway unreachable, misconfigured or refused the request (not a card decline). */
class PaymentFailed extends RuntimeException {}
