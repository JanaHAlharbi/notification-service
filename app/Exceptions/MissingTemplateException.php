<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when no NotificationTemplate exists for a given event_type/channel
 * pair. Per R-6, this must surface as a clear, specific error rather than
 * a broken/blank message being sent to a user.
 */
class MissingTemplateException extends RuntimeException
{
}
