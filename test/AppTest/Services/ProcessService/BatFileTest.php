<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Services\ProcessService\BatFile;
use PHPUnit\Framework\TestCase;

final class BatFileTest extends TestCase
{
    public function testBuildsContentWithDirectoryAndArgs(): void
    {
        $content = BatFile::content('C:\Games\My Server\Game.exe', ['-config "C:\cfg.json"', '-maxFPS 60']);

        self::assertSame(
            "@echo off\r\n"
            . "cd /d \"C:\Games\My Server\"\r\n"
            . "start \"\" \"C:\Games\My Server\Game.exe\" -config \"C:\cfg.json\" -maxFPS 60\r\n",
            $content,
        );
    }

    public function testCutsDirectoryByForwardSlash(): void
    {
        $content = BatFile::content('/opt/games/Game.exe', []);

        self::assertSame("@echo off\r\ncd /d \"/opt/games\"\r\nstart \"\" \"/opt/games/Game.exe\"\r\n", $content);
    }

    public function testDirectoryDefaultsToDotWithoutSeparator(): void
    {
        $content = BatFile::content('Game.exe', []);

        self::assertSame("@echo off\r\ncd /d \".\"\r\nstart \"\" \"Game.exe\"\r\n", $content);
    }
}
