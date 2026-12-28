<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

final class BookingNumber
{
    // No 0/O or 1/I: the number is read out loud on the phone.
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generate(): string
    {
        $code = '';

        for ($i = 0; $i < 8; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return "RES-{$code}";
    }
}
