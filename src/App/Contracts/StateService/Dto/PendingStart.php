<?php

declare(strict_types=1);

namespace App\Contracts\StateService\Dto;

use App\Contracts\StateService\Enums\Phase;

/**
 * Сохранённое состояние одной команды Start между короткими запусками планировщика.
 */
final readonly class PendingStart
{
    /** Принимает поля, которые лежат в файле состояния между запусками. */
    public function __construct(
        /** Идентификатор команды с бекенда. */
        public string $uid,
        /** Текущая фаза. Пока файл есть, новый опрос не делается. */
        public Phase $phase,
        /** `started` или `failed`, когда фаза уже `reporting`. */
        public ?string $reportStatus,
        /** Причина `failed`. Пусто для успешного старта и для фаз до отчёта. */
        public ?string $failReason,
    ) {
    }
}
