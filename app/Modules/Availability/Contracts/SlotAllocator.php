<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

/**
 * Every method must be called inside a database transaction.
 */
interface SlotAllocator
{
    /** Serialises all writers of a resource until the transaction ends. Call it before reading. */
    public function lock(string $resourceId): void;

    public function allocate(AllocationRequest $request): Allocation;

    public function confirm(string $allocationId): void;

    public function release(string $allocationId): void;
}
