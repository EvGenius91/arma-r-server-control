<?php

declare(strict_types=1);

namespace App\Contracts\BackendService\Dto;

/**
 * Исход запуска, который проход отправляет на бекенд.
 */
final readonly class StartReport
{
    /** Принимает исход, который ещё предстоит отправить. */
    public function __construct(
        /** Идентификатор команды, к которой относится исход. */
        public string $uid,
        /** `started` или `failed`. */
        public string $status,
        /** Код неудачи: `bat_not_found`, `start_failed`, `exe_still_running`, `unknown_command`. */
        public ?string $failReason,
    ) {
    }
}
