<?php

declare(strict_types=1);

namespace App\Contracts\LockService;

use App\Contracts\LockService\Exceptions\LockServiceException;

/**
 * Не даёт двум проходам `server-control:run` идти одновременно.
 */
interface LockServiceInterface
{
    /**
     * Захватывает lock без ожидания.
     *
     * @return bool false, только если lock уже держит другой проход.
     * @throws LockServiceException Каталог или файл lock создать нельзя.
     */
    public function acquire(): bool;

    /** Отпускает lock текущего прохода. */
    public function release(): void;
}
