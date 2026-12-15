<?php

declare(strict_types=1);

namespace App\ServerControl;

use function microtime;
use function sleep;

final class SystemClock implements ClockInterface, SleeperInterface
{
    public function now(): float
    {
        return microtime(true);
    }

    public function sleep(int $seconds): void
    {
        sleep($seconds);
    }
}
