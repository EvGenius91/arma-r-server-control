<?php

declare(strict_types=1);

namespace App\Contracts\ServerControlService\Dto;

/**
 * Локальные адрес бекенда, путь к bat, имя exe и таймаут ожидания.
 */
final readonly class Settings
{
    /** Принимает уже разобранные значения локального конфига. */
    public function __construct(
        /** Базовый URL бекенда без завершающего слэша. */
        public string $backendBaseUrl,
        /** Полный путь к bat, который запускает игру. */
        public string $batPath,
        /** Имя образа процесса для tasklist и taskkill. */
        public string $exeName,
        /** Секунды ожидания исчезновения exe. 180, если ключ в конфиге отсутствует. */
        public int $waitTimeoutSeconds,
    ) {
    }
}
