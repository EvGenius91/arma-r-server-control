<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Services\ProcessService\ProcessService;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function sys_get_temp_dir;
use function uniqid;

final class ProcessServiceWriteBatTest extends TestCase
{
    public function testWritesContentToPath(): void
    {
        $path = sys_get_temp_dir() . '/sc-write-bat-' . uniqid('', true) . '.bat';

        self::assertTrue((new ProcessService())->writeBat($path, '@echo off'));
        self::assertSame('@echo off', file_get_contents($path));
    }

    public function testFailsWhenTargetIsDirectory(): void
    {
        self::assertFalse((new ProcessService())->writeBat(sys_get_temp_dir(), '@echo off'));
    }
}
