<?php

declare(strict_types=1);

namespace App\Services\LockService;

use App\Contracts\LockService\Exceptions\LockServiceException;
use App\Contracts\LockService\LockServiceInterface;

use function dirname;
use function fclose;
use function file_exists;
use function flock;
use function fopen;
use function is_dir;
use function mkdir;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_UN;

/**
 * Файловый lock одного прохода. Занятый flock — не ошибка, сломанный каталог — ошибка.
 */
final class LockService implements LockServiceInterface
{
    /** @var resource|null Открытый файл, пока этот проход держит lock. */
    private $handle;

    /** @param string $path Путь к `data/poll.lock`. */
    public function __construct(private readonly string $path)
    {
    }

    /**
     * {@inheritdoc}
     */
    public function acquire(): bool
    {
        if ($this->handle !== null) {
            return true;
        }

        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            if (file_exists($directory) || ! mkdir($directory, 0775, true) || ! is_dir($directory)) {
                throw new LockServiceException('Cannot create ' . $directory);
            }
        }

        $handle = fopen($this->path, 'c+');
        if ($handle === false) {
            throw new LockServiceException('Cannot open ' . $this->path);
        }

        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return false;
        }

        $this->handle = $handle;

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function release(): void
    {
        if ($this->handle === null) {
            return;
        }

        flock($this->handle, LOCK_UN);
        fclose($this->handle);
        $this->handle = null;
    }
}
