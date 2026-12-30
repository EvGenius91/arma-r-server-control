<?php

declare(strict_types=1);

namespace App\Contracts\ServerControlService\Dto;

/**
 * Локальные адрес бекенда, путь exe и аргументы игры, имя образа и таймаут ожидания.
 */
final readonly class Settings
{
    /** Принимает уже разобранные значения локального конфига. */
    public function __construct(
        /** Базовый URL бекенда без завершающего слэша. */
        public string $backendBaseUrl,
        /** Полный путь к exe игры. */
        public string $gameExePath,
        /** @var list<string> Аргументы запуска дословно, как в bat. */
        public array $gameArgs,
        /** Имя образа процесса для tasklist и taskkill. */
        public string $exeName,
        /** Секунды ожидания исчезновения exe. 180, если ключ в конфиге отсутствует. */
        public int $waitTimeoutSeconds,
    ) {
    }
}
