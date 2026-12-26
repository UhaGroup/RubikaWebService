<?php

declare(strict_types=1);

namespace RubikaWS\Exceptions;

use RuntimeException;
use Throwable;

class RubikaWSException extends RuntimeException
{
    public function __construct(
        string $message = '',
        public readonly int $statusCode = 0,
        public readonly ?array $responseBody = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
