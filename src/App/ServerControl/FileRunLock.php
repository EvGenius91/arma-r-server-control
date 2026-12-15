<?php

declare(strict_types=1);

namespace App\ServerControl;

use RuntimeException;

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

final class FileRunLock implements RunLockInterface
{
    /** @var resource|null */
    private $handle;

    public function __construct(private readonly string $path)
    {
    }

    public function acquire(): bool
    {
        if ($this->handle !== null) {
            return true;
        }

        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            if (file_exists($directory) || ! mkdir($directory, 0775, true) || ! is_dir($directory)) {
                throw new RuntimeException('Cannot create ' . $directory);
            }
        }

        $handle = fopen($this->path, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot open ' . $this->path);
        }

        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return false;
        }

        $this->handle = $handle;

        return true;
    }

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
