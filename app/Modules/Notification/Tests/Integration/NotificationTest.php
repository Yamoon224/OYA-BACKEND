<?php

use App\Modules\Identity\Contracts\Role;
use App\Modules\Notification\Domain\Message;
use App\Modules\Notification\Domain\Recipient;
use App\Modules\Notification\Infrastructure\BackofficeAlert;
use App\Modules\Notification\Infrastructure\MailChannel;
use App\Modules\Notification\Infrastructure\PushChannel;
use App\Modules\Notification\Infrastructure\SendBookingNotification;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->travelTo(NOW.' UTC');
});

/** @return list<string> */
function sentSubjects(): array
{
    return app('mailer')->getSymfonyTransport()->messages()
        ->map(fn ($sent) => $sent->getOriginalMessage()->getSubject())->values()->all();
}

it('e-mails the confirmation with the booking number, and the reason of a refusal', function () {
    $resource = makeResource(['auto_confirm' => false]);
    $agent = makeUser(Role::Agent, [$resource->establishment_id]);
    actingAsUser(makeUser());
    $booking = book($resource)->json('data');

    actingAsUser($agent);
    $this->postJson("/api/v1/admin/bookings/{$booking['id']}/reject", ['reason' => 'Complet']);

    expect(sentSubjects())->toBe(["Demande de réservation {$booking['number']} reçue", "Demande {$booking['number']} refusée"]);
});

it('alerts the backoffice of a new booking', function () {
    Event::fake([BackofficeAlert::class]);
    $resource = makeResource();
    actingAsUser(makeUser());
    book($resource);

    Event::assertDispatched(BackofficeAlert::class, fn (BackofficeAlert $a) => $a->establishmentId === $resource->establishment_id && $a->type === 'created');
});

it('keeps the booking when the mail service is down, the job being retried', function () {
    Queue::fake();
    $resource = makeResource();
    actingAsUser(makeUser());

    book($resource)->assertCreated();

    Queue::assertPushed(SendBookingNotification::class, fn (SendBookingNotification $job) => $job->channel === 'mail' && $job->tries > 1 && $job->backoff() !== []);
});

it('still answers 201 when sending fails on the spot', function () {
    $this->mock(Mailer::class)->shouldReceive('raw')->andThrow(new RuntimeException('smtp down'));
    $resource = makeResource();
    actingAsUser(makeUser());

    book($resource)->assertCreated();
    expect(DB::table('bookings')->count())->toBe(1);
});

it('reminds each booking once', function () {
    $resource = makeResource();
    actingAsUser(makeUser());
    book($resource, ['starts_at' => '2027-01-05T09:00:00+00:00'])->assertCreated();
    $this->travel(5)->hours();
    Queue::fake();

    $this->artisan('bookings:remind')->assertSuccessful();
    $this->artisan('bookings:remind')->assertSuccessful();

    Queue::assertPushed(SendBookingNotification::class, 2); // one e-mail and one push job
});

it('lets an administrator rewrite a message', function () {
    actingAsUser(makeUser(Role::Admin));
    $this->putJson('/api/v1/admin/notification-templates/confirmed', ['subject' => 'OK {number}', 'body' => 'Merci {name}'])
        ->assertJsonPath('data.customized', true);
    $resource = makeResource();
    actingAsUser(makeUser());
    $number = book($resource)->json('data.number');

    expect(sentSubjects())->toContain("OK {$number}");
});

// Liskov: every channel honours the same contract.
it('does nothing for a recipient it cannot reach', function (string $channel) {
    Http::fake();
    $recipient = new Recipient(1, 'Awa', 'awa@example.com');

    app($channel)->send($recipient, new Message('s', 'b'));

    expect(app($channel)->name())->toBeString();
    Http::assertNothingSent();
})->with([MailChannel::class, PushChannel::class]);
