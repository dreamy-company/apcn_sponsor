<?php

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a change that must be justified is attempted without a reason.
 */
class MissingActivityReasonException extends InvalidArgumentException {}
