<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when something tries to change a deal that is no longer a draft
 * (BR-05: finalized deals are immutable).
 */
class DealNotEditableException extends RuntimeException {}
