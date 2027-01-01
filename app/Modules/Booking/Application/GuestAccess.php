<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use Ramsey\Uuid\Uuid;

/**
 * What stands for an account when there is none: a stable author id derived from the e-mail,
 * and a secret per booking that lets its owner follow or cancel it.
 */
final class GuestAccess
{
    public function __construct(private readonly string $secret, private readonly string $webUrl) {}

    /** Scopes the idempotency keys of a guest to their own e-mail address. */
    public function authorId(string $email): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, 'mailto:'.mb_strtolower($email))->toString();
    }

    public function token(string $bookingId): string
    {
        return hash_hmac('sha256', 'guest-booking:'.$bookingId, $this->secret);
    }

    public function accepts(string $bookingId, string $token): bool
    {
        return hash_equals($this->token($bookingId), $token);
    }

    /** The token sits after the #, so that it never reaches a server log. */
    public function link(string $bookingId): string
    {
        return rtrim($this->webUrl, '/').'/reserver/confirmation/'.$bookingId.'#cle='.$this->token($bookingId);
    }
}
