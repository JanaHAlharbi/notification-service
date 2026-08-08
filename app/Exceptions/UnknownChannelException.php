<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a delivery references a channel that has no registered
 * provider in config/notifications.php.
 */
class UnknownChannelException extends RuntimeException
{
}
