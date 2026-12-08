<?php

namespace App\Payments;

use RuntimeException;

/** The provider refused or could not be reached. The message is safe to show the customer. */
class PaymentFailed extends RuntimeException {}
