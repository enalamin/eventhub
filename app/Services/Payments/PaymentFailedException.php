<?php

namespace App\Services\Payments;

use RuntimeException;

/**
 * Thrown when the payment provider could not be reached or refused a request.
 *
 * A failed payment must never be treated as "no payment needed", so this
 * exception separates a broken gateway from a gateway that is simply not
 * configured.
 */
class PaymentFailedException extends RuntimeException {}
