<?php

namespace App\Exceptions;

use RuntimeException;

/** Carrier API down, refused or not configured: the store falls back to the contingency table. */
class ShippingUnavailable extends RuntimeException {}
