<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Services\ProcessService\BatStartLine;
use PHPUnit\Framework\TestCase;

final class BatStartLineTest extends TestCase
{
    public function testQuotesWindowsPathWithSpaces(): void
    {
        $expected = 'powershell -NoProfile -Command "Start-Process -FilePath \'C:\Games\My Server\start.bat\''
            . ' -WorkingDirectory \'C:\Games\My Server\'"';

        self::assertSame($expected, BatStartLine::command('C:\Games\My Server\start.bat'));
    }
}
