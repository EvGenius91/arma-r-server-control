<?php

declare(strict_types=1);

namespace App\Contracts\ClockService;

/**
 * Время и пауза для ожидания exe.
 */
interface ClockServiceInterface
{
    /** Секунды с дробной частью. Монотонность не обещается. */
    public function now(): float;

    /** Ждёт указанное число секунд. */
    public function sleep(int $seconds): void;
}
