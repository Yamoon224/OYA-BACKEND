<?php

declare(strict_types=1);

namespace App\Modules\Transport\Application;

use App\Modules\Transport\Domain\RideStatus;
use App\Modules\Transport\Domain\VoiceCaller;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

final class CallDriver implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 20;

    public function __construct(public readonly string $rideId) {}

    public function handle(VoiceCaller $caller, TransportRepository $transport): void
    {
        $ride = $transport->ride($this->rideId);

        // Cancelled or lapsed while the job waited: nobody should be rung any more.
        if ($ride === null || $ride->taxi === null || $ride->status !== RideStatus::Requested) {
            return;
        }

        $rang = $caller->call($ride->taxi->phone, "Bonjour. Nouvelle course OYA numéro {$ride->number}. "
            ."{$ride->passengerName} vous attend. Destination : {$ride->destination}. "
            .'Ouvrez votre page chauffeur pour voir sa position et répondre.');

        $transport->setCallStatus($ride->id, $rang ? 'placed' : 'simulated');
    }

    public function failed(?Throwable $error): void
    {
        app(TransportRepository::class)->setCallStatus($this->rideId, 'failed');
    }
}
