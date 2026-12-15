<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Process;

use App\ServerControl\Process\BatStartLine;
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
