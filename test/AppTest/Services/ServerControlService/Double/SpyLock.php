<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService\Double;

use App\Contracts\LockService\LockServiceInterface;

final class SpyLock implements LockServiceInterface
{
    public function __construct(private readonly bool $busy = false)
    {
    }

    public function acquire(): bool
    {
        return ! $this->busy;
    }

    public function release(): void
    {
    }
}
