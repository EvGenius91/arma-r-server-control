<?php

declare(strict_types=1);

namespace App\Contracts\ProcessService;

use App\Contracts\ProcessService\Exceptions\ProcessQueryException;

/**
 * Процесс игры на Windows: проверка, taskkill и запуск bat.
 */
interface ProcessServiceInterface
{
    /**
     * Ищет образ среди запущенных процессов.
     *
     * @throws ProcessQueryException Список процессов получить нельзя. Это не значит, что exe остановлен.
     */
    public function isRunning(string $exeName): bool;

    /** Принудительно завершает процессы с этим именем образа. */
    public function kill(string $exeName): void;

    /**
     * Запускает bat через `cmd /c start` и не ждёт саму игру.
     *
     * @return bool true, если `cmd` завершился с кодом 0.
     */
    public function startBat(string $batPath): bool;

    /** Пишет bat на диск. true, если файл записан. */
    public function writeBat(string $path, string $content): bool;
}
