<?php

declare(strict_types=1);

namespace App\Modules\Booking\Presentation;

use App\Modules\Booking\Application\NewBooking;
use App\Modules\Shared\Domain\DomainException;
use DateTimeImmutable;
use Illuminate\Http\Request;

final class BookingInput
{
    /** @return array<string, list<string>> */
    public static function periodRules(): array
    {
        return [
            // The offset is mandatory: a time without one would be ambiguous.
            'starts_at' => ['required_without:start_date', 'nullable', 'date_format:Y-m-d\TH:i:sP'],
            'start_date' => ['required_without:starts_at', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['required_with:start_date', 'nullable', 'date_format:Y-m-d', 'after:start_date'],
        ];
    }

    public static function guestBooking(Request $request): NewBooking
    {
        // The name ends up in an e-mail sent to whatever address was typed: no links in it.
        $contact = $request->validate([
            'customer_name' => ['required', 'string', 'max:80', 'not_regex:~://|www\\.|[\r\n<>]~i'],
            'customer_email' => ['required', 'string', 'email', 'max:190'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{6,}$/'],
        ]);
        $booking = self::newBooking($request, byStaff: false);

        return new NewBooking(
            resourceId: $booking->resourceId,
            partySize: $booking->partySize,
            idempotencyKey: $booking->idempotencyKey,
            startsAt: $booking->startsAt,
            startDate: $booking->startDate,
            endDate: $booking->endDate,
            customerName: (string) $contact['customer_name'],
            customerPhone: (string) $contact['customer_phone'],
            customerEmail: mb_strtolower((string) $contact['customer_email']),
        );
    }

    public static function newBooking(Request $request, bool $byStaff): NewBooking
    {
        $key = (string) $request->header('Idempotency-Key');

        if ($key === '' || strlen($key) > 100) {
            throw new DomainException('idempotency_key_required', 400);
        }

        $rules = [
            'resource_id' => ['required', 'uuid'],
            'party_size' => ['required', 'integer', 'min:1'],
            ...self::periodRules(),
        ];

        if ($byStaff) {
            $rules['client_id'] = ['nullable', 'integer', 'exists:users,id'];
            $rules['customer_name'] = ['required_without:client_id', 'nullable', 'string', 'max:120'];
            $rules['customer_phone'] = ['nullable', 'string', 'max:30'];
        }

        $data = $request->validate($rules);

        return new NewBooking(
            resourceId: (string) $data['resource_id'],
            partySize: (int) $data['party_size'],
            idempotencyKey: $key,
            startsAt: isset($data['starts_at']) ? new DateTimeImmutable($data['starts_at']) : null,
            startDate: $data['start_date'] ?? null,
            endDate: $data['end_date'] ?? null,
            clientId: isset($data['client_id']) ? (string) $data['client_id'] : null,
            customerName: $data['customer_name'] ?? null,
            customerPhone: $data['customer_phone'] ?? null,
        );
    }
}
