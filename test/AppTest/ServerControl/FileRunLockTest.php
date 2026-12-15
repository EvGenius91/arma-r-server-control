<?php

declare(strict_types=1);

namespace AppTest\ServerControl;

use App\ServerControl\FileRunLock;
use PHPUnit\Framework\TestCase;

use function sys_get_temp_dir;
use function uniqid;

final class FileRunLockTest extends TestCase
{
    public function testSecondAcquireWaitsForRelease(): void
    {
        $path   = sys_get_temp_dir() . '/server-control-lock-' . uniqid('', true) . '/poll.lock';
        $first  = new FileRunLock($path);
        $second = new FileRunLock($path);

        self::assertTrue($first->acquire());
        self::assertFalse($second->acquire());

        $first->release();

        self::assertTrue($second->acquire());
        $second->release();
    }
}
