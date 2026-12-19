<?php

declare(strict_types=1);

namespace App\Contracts\LogService;

/**
 * Строка журнала одного события прохода.
 */
interface LogServiceInterface
{
    /**
     * Пишет время, uid или `-`, имя события и необязательную подробность.
     */
    public function log(?string $uid, string $event, ?string $detail = null): void;
}
