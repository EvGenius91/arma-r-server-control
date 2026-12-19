<?php

declare(strict_types=1);

namespace App\Services\ClockService;

use App\Contracts\ClockService\ClockServiceInterface;

use function microtime;
use function sleep;

/**
 * Часы и пауза процесса для ожидания exe.
 */
final readonly class ClockService implements ClockServiceInterface
{
    /**
     * {@inheritdoc}
     */
    public function now(): float
    {
        return microtime(true);
    }

    /**
     * {@inheritdoc}
     */
    public function sleep(int $seconds): void
    {
        sleep($seconds);
    }
}
