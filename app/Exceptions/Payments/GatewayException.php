<?php

declare(strict_types=1);

namespace App\Exceptions\Payments;

use RuntimeException;

/** The gateway could not be reached or refused the request (safe to show a generic message). */
class GatewayException extends RuntimeException {}
