<?php

declare(strict_types=1);

namespace App\Modules\Transport\Application;

use App\Modules\Transport\Domain\Taxi;

/** The secrets that stand for a session: one per driver, one per ride. */
final class TransportAccess
{
    public function __construct(private readonly string $secret, private readonly string $webUrl) {}

    public function driverToken(Taxi $taxi): string
    {
        return hash_hmac('sha256', "driver:{$taxi->id}:{$taxi->linkVersion}", $this->secret);
    }

    /** The token sits after the #, so that it never reaches a server log. */
    public function driverLink(Taxi $taxi): string
    {
        return rtrim($this->webUrl, '/').'/chauffeur/'.$taxi->id.'#cle='.$this->driverToken($taxi);
    }

    public function rideToken(string $rideId): string
    {
        return hash_hmac('sha256', "ride:{$rideId}", $this->secret);
    }
}
