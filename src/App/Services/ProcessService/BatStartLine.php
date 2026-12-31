<?php

declare(strict_types=1);

namespace App\Services\ProcessService;

use function max;
use function str_replace;
use function strrpos;
use function substr;

/**
 * Строка запуска bat через PowerShell `Start-Process`: не ждёт завершения игры,
 * в отличие от `cmd /c start`, чьи пайпы наследует вся цепочка окон.
 */
final class BatStartLine
{
    /**
     * Путь bat и его каталог в одинарных кавычках PowerShell.
     */
    public static function command(string $batPath): string
    {
        return 'powershell -NoProfile -Command "Start-Process -FilePath \''
            . self::escape($batPath)
            . '\' -WorkingDirectory \''
            . self::escape(self::directory($batPath))
            . '\'"';
    }

    /** Каталог пути по последнему `\` или `/`. Нет ни одного — `.`. */
    public static function directory(string $path): string
    {
        $backslash = strrpos($path, '\\');
        $slash     = strrpos($path, '/');
        $cut       = max(
            $backslash === false ? -1 : $backslash,
            $slash === false ? -1 : $slash,
        );

        return $cut < 0 ? '.' : substr($path, 0, $cut);
    }

    /** Готовит один аргумент в одинарных кавычках PowerShell. */
    private static function escape(string $value): string
    {
        return str_replace('\'', '\'\'', $value);
    }
}
