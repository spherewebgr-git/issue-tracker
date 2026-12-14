<?php

namespace App\Exceptions;

use RuntimeException;

/** A business rule blocked the requested change (shown to the user as a message). */
class RuleViolationException extends RuntimeException
{
}
