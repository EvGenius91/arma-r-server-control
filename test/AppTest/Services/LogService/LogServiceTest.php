<?php

declare(strict_types=1);

namespace AppTest\Services\LogService;

use App\Services\LogService\LogService;
use PHPUnit\Framework\TestCase;

use function file;
use function sys_get_temp_dir;
use function uniqid;

use const FILE_IGNORE_NEW_LINES;

final class LogServiceTest extends TestCase
{
    public function testAppendsUidAndEmptyUid(): void
    {
        $path   = sys_get_temp_dir() . '/server-control-log-' . uniqid('', true) . '/server-control.log';
        $logger = new LogService($path);

        $logger->log('u1', 'taskkill');
        $logger->log(null, 'poll-empty');

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        self::assertIsArray($lines);
        self::assertCount(2, $lines);
        self::assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2} u1 taskkill$/',
            $lines[0],
        );
        self::assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2} - poll-empty$/',
            $lines[1],
        );
    }
}
