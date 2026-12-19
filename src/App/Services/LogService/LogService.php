<?php

declare(strict_types=1);

namespace App\Services\LogService;

use App\Contracts\LogService\LogServiceInterface;

use function date;
use function dirname;
use function file_put_contents;
use function is_dir;
use function mkdir;

use const DATE_ATOM;
use const FILE_APPEND;

/**
 * Дописывает события прохода в `data/server-control.log`.
 */
final readonly class LogService implements LogServiceInterface
{
    /** @param string $path Путь к файлу журнала. */
    public function __construct(private string $path)
    {
    }

    /**
     * {@inheritdoc}
     */
    public function log(?string $uid, string $event, ?string $detail = null): void
    {
        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $line = date(DATE_ATOM) . ' ' . ($uid ?? '-') . ' ' . $event;
        if ($detail !== null && $detail !== '') {
            $line .= ' ' . $detail;
        }
        file_put_contents($this->path, $line . "\n", FILE_APPEND);
    }
}
