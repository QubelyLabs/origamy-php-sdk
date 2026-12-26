<?php

declare(strict_types=1);

namespace Origamy\Exceptions;

/**
 * A batch that could not be delivered.
 *
 * $statusCode is 0 when no response arrived. $retryable is false when sending
 * the same batch again cannot succeed, so the client drops it at once. Any
 * other exception thrown by a custom dispatcher is treated as retryable.
 */
class DispatchException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly bool $retryable = true,
    ) {
        parent::__construct($message, $statusCode);
    }
}
