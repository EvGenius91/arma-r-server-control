<?php

declare(strict_types=1);

namespace App\Contracts\ServerControlService;

/**
 * Один проход планировщика: опрос, ожидание exe, запуск bat и отчёт.
 */
interface ServerControlServiceInterface
{
    /**
     * Держит lock до конца прохода.
     *
     * @return int 0, если команды нет, lock занят или `started` доставлен. Иначе 1.
     */
    public function run(): int;
}
