<?php

namespace App\Exceptions;

/**
 * Thrown when bill generation is attempted on a reading that is still within
 * the biller's configured hold window (bill_hold_hours).
 *
 * This is not an error — it is an expected, intentional deferral.
 * Callers should catch this and treat it as "reading saved, bill pending".
 */
class BillHoldException extends \RuntimeException {}
