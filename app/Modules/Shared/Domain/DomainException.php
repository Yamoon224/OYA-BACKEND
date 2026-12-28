<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain;

/**
 * Business error with a stable code (RFC 9457) and the HTTP status that fits it.
 */
class DomainException extends \DomainException
{
    public function __construct(
        public readonly string $errorCode,
        public readonly int $status = 422,
    ) {
        parent::__construct($errorCode);
    }

    public static function notFound(): self
    {
        return new self('not_found', 404);
    }

    public static function forbidden(): self
    {
        return new self('forbidden', 403);
    }
}
