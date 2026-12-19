<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Services\ProcessService\BatStartLine;
use PHPUnit\Framework\TestCase;

final class BatStartLineTest extends TestCase
{
    public function testQuotesWindowsPathWithSpaces(): void
    {
        self::assertSame(
            'cmd.exe /c start "" /D "C:\Games\My Server" "C:\Games\My Server\start.bat"',
            BatStartLine::command('C:\Games\My Server\start.bat'),
        );
    }
}
