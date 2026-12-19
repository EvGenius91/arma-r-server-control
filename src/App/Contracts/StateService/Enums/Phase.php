<?php

declare(strict_types=1);

namespace App\Contracts\StateService\Enums;

/**
 * Фаза незавершённого старта в `data/pending-start.json`.
 */
enum Phase: string
{
    /** Exe ещё может быть запущен: ждать или сделать taskkill по таймауту. */
    case Waiting = 'waiting';

    /** Exe уже нет. Следующий шаг — запуск bat, если образ так и не появился. */
    case Launching = 'launching';

    /** Исход записан и ждёт доставки на бекенд. */
    case Reporting = 'reporting';
}
