<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when an issue changed after the form was opened (optimistic lock). */
class StaleIssueException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Το θέμα ενημερώθηκε από άλλον χρήστη πριν από την αποθήκευση. Ανανεώστε τη σελίδα και δοκιμάστε ξανά.');
    }
}
