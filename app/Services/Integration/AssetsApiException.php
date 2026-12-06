<?php

namespace App\Services\Integration;

use RuntimeException;
use Throwable;

class AssetsApiException extends RuntimeException
{
    /**
     * @param  array<string, string>  $errors
     */
    public function __construct(
        string $message,
        public readonly int $status = 502,
        public readonly ?array $payload = null,
        public readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }
}
