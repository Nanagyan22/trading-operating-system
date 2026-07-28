<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class BrokerConnectionException extends RuntimeException
{
    public function __construct(
        string           $message,
        public readonly string $brokerIdentifier = 'unknown',
        int              $code = 0,
        ?\Throwable      $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
