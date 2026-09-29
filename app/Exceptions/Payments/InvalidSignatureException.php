<?php

declare(strict_types=1);

namespace App\Exceptions\Payments;

use RuntimeException;

/** A webhook/return request failed authenticity checks. Never act on its contents. */
class InvalidSignatureException extends RuntimeException {}
