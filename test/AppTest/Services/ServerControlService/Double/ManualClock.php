<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService\Double;

use App\Contracts\ClockService\ClockServiceInterface;

final class ManualClock implements ClockServiceInterface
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
