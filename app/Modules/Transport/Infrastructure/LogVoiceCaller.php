<?php

declare(strict_types=1);

namespace App\Modules\Transport\Infrastructure;

use App\Modules\Transport\Domain\VoiceCaller;
use Psr\Log\LoggerInterface;

final class LogVoiceCaller implements VoiceCaller
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function call(string $phone, string $message): bool
    {
        $this->logger->info('Simulated voice call to a driver', ['phone' => $phone, 'message' => $message]);

        return false;
    }
}
