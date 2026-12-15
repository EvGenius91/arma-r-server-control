<?php

declare(strict_types=1);

namespace App\ServerControl\Process;

use function max;
use function str_replace;
use function strrpos;
use function substr;

final class BatStartLine
{
    public static function command(string $batPath): string
    {
        $backslash = strrpos($batPath, '\\');
        $slash     = strrpos($batPath, '/');
        $cut       = max(
            $backslash === false ? -1 : $backslash,
            $slash === false ? -1 : $slash,
        );
        $directory = $cut < 0 ? '.' : substr($batPath, 0, $cut);

        return 'cmd.exe /c start "" /D "'
            . self::escape($directory)
            . '" "'
            . self::escape($batPath)
            . '"';
    }

    private static function escape(string $value): string
    {
        return str_replace('"', '\"', $value);
    }
}
