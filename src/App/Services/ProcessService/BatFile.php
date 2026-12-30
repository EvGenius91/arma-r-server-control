<?php

declare(strict_types=1);

namespace App\Services\ProcessService;

use function implode;

/**
 * Содержимое bat запуска игры из пути exe и аргументов. Конец строки `\r\n`.
 */
final class BatFile
{
    /**
     * Три строки: `@echo off`, каталог exe, запуск exe с аргументами как есть.
     *
     * @param list<string> $args
     */
    public static function content(string $exePath, array $args): string
    {
        $lines = [
            '@echo off',
            'cd /d "' . BatStartLine::directory($exePath) . '"',
            'start "" "' . $exePath . '"' . ($args === [] ? '' : ' ' . implode(' ', $args)),
        ];

        return implode("\r\n", $lines) . "\r\n";
    }
}
