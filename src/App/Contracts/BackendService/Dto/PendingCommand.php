<?php

declare(strict_types=1);

namespace App\Contracts\BackendService\Dto;

/**
 * Команда, один раз снятая с очереди server-control.
 */
final readonly class PendingCommand
{
    /** Принимает uid и тип команды, как их отдал бекенд. */
    public function __construct(
        /** Идентификатор команды. Им же отчитываются об исходе. */
        public string $uid,
        /** Тип команды. Проход умеет только `Start`. */
        public string $type,
    ) {
    }
}
