<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\ClockInterface;
use App\ServerControl\SleeperInterface;

final class ManualClock implements ClockInterface, SleeperInterface
{
    public float $now = 0;
    public int $slept = 0;

    public function now(): float
    {
        return $this->now;
    }

    public function sleep(int $seconds): void
    {
        $this->now   += $seconds;
        $this->slept += $seconds;
    }
}
