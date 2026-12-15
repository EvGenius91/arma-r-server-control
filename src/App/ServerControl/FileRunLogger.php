<?php

declare(strict_types=1);

namespace App\ServerControl;

use function date;
use function dirname;
use function file_put_contents;
use function is_dir;
use function mkdir;

use const DATE_ATOM;
use const FILE_APPEND;

final class FileRunLogger implements RunLoggerInterface
{
    public function __construct(private readonly string $path)
    {
    }

    public function log(?string $uid, string $event): void
    {
        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $line = date(DATE_ATOM) . ' ' . ($uid ?? '-') . ' ' . $event . "\n";
        file_put_contents($this->path, $line, FILE_APPEND);
    }
}
