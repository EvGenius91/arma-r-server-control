<?php

declare(strict_types=1);

namespace AppTest\Services\LockService;

use App\Contracts\LockService\Exceptions\LockServiceException;
use App\Services\LockService\LockService;
use PHPUnit\Framework\TestCase;

use function sys_get_temp_dir;
use function tempnam;
use function uniqid;
use function unlink;

final class LockServiceTest extends TestCase
{
    public function testSecondAcquireWaitsForRelease(): void
    {
        $path   = sys_get_temp_dir() . '/server-control-lock-' . uniqid('', true) . '/poll.lock';
        $first  = new LockService($path);
        $second = new LockService($path);

        self::assertTrue($first->acquire());
        self::assertFalse($second->acquire());

        $first->release();

        self::assertTrue($second->acquire());
        $second->release();
    }

    public function testUnwritableDirectoryThrows(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'lock');
        self::assertIsString($file);

        $lock = new LockService($file . '/poll.lock');

        $this->expectException(LockServiceException::class);
        try {
            $lock->acquire();
        } finally {
            unlink($file);
        }
    }
}
