<?php

declare(strict_types=1);

namespace App\Services\ServerControlService;

use function getcwd;

/**
 * Каталог, из которого запущен `laminas`. От него считаются файлы в `data/`.
 */
final class WorkingDirectory
{
    public static function path(): string
    {
        $root = getcwd();

        return $root === false ? '.' : $root;
    }
}
