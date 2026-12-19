<?php

declare(strict_types=1);

namespace App\Contracts\StateService;

use App\Contracts\StateService\Dto\PendingStart;
use App\Contracts\StateService\Exceptions\StateServiceException;

/**
 * Файл незавершённого старта. Пока он есть, проход не опрашивает бекенд.
 */
interface StateServiceInterface
{
    /**
     * Читает сохранённую фазу.
     *
     * @return PendingStart|null null, если файла нет.
     * @throws StateServiceException Файл есть, но фазу или поля разобрать нельзя.
     */
    public function load(): ?PendingStart;

    /** Записывает фазу целиком. */
    public function save(PendingStart $state): void;

    /** Удаляет файл после доставленного отчёта. */
    public function delete(): void;
}
