<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A business-rule failure that should reach the client as a JSON error.
 *
 * Rendered in bootstrap/app.php as:
 * { "message": "...", "code": "CAPACITY_REACHED", ...extra }
 */
final class ApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra  Additional fields merged into the response body.
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 422,
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }
}
