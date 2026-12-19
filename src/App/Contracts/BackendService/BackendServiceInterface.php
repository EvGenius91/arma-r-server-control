<?php

declare(strict_types=1);

namespace App\Contracts\BackendService;

use App\Contracts\BackendService\Dto\PendingCommand;
use App\Contracts\BackendService\Dto\StartReport;
use App\Contracts\BackendService\Exceptions\BackendException;

/**
 * Очередь команд server-control. Команда забирается один раз.
 */
interface BackendServiceInterface
{
    /**
     * Возвращает ожидающую команду или null, если очереди нет.
     *
     * @throws BackendException Транспорт, JSON-RPC error или status, отличный от Ok.
     */
    public function getPendingStart(): ?PendingCommand;

    /**
     * Сообщает исход запуска. Повтор того же uid и исхода бекенд принимает.
     *
     * @throws BackendException Отчёт не принят. Вызвавший код оставляет файл состояния.
     */
    public function reportStart(StartReport $report): void;
}
