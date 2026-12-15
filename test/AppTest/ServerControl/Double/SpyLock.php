<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\RunLockInterface;

final class SpyLock implements RunLockInterface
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
