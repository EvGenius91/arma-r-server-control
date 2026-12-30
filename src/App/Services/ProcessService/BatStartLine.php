<?php

declare(strict_types=1);

namespace App\Services\ProcessService;

use function max;
use function str_replace;
use function strrpos;
use function substr;

/**
 * Строка `cmd.exe /c start` для bat. Каталог берётся по последнему `\` или `/`.
 */
final class BatStartLine
{
    /**
     * Каталог и полный путь bat в двойных кавычках. Внутренняя кавычка экранируется как `\"`.
     */
    public static function command(string $batPath): string
    {
        return 'cmd.exe /c start "" /D "'
            . self::escape(self::directory($batPath))
            . '" "'
            . self::escape($batPath)
            . '"';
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

    /** Готовит один аргумент в двойных кавычках. */
    private static function escape(string $value): string
    {
        return str_replace('"', '\"', $value);
    }
}
