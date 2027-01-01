<?php

declare(strict_types=1);

namespace App\Modules\Transport\Domain;

/** Rings a phone and reads a message to whoever answers. */
interface VoiceCaller
{
    /**
     * @return bool false when nothing really rang (simulation)
     *
     * @throws \RuntimeException when the operator refuses, so that the call is retried
     */
    public function call(string $phone, string $message): bool;
}
