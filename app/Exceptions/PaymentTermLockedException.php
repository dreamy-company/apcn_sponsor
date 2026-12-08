<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a paid (or proven) payment term would be removed or re-priced.
 */
class PaymentTermLockedException extends RuntimeException {}
