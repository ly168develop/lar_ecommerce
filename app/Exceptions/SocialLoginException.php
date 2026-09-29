<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A social sign-in that cannot proceed; the message is meant for the visitor. */
class SocialLoginException extends RuntimeException {}
