<?php

declare(strict_types=1);

namespace AppTest\Services\ProcessService;

use App\Contracts\ProcessService\Exceptions\ProcessQueryException;
use App\Services\ProcessService\TasklistQuery;
use PHPUnit\Framework\TestCase;

final class TasklistQueryTest extends TestCase
{
    public function testMatchingCsvImageIsRunning(): void
    {
        $stdout = "\"ArmaReforgerServer.exe\",\"1234\",\"Console\",\"1\",\"100,000 K\"\n";

        self::assertTrue(TasklistQuery::imageIsRunning('ArmaReforgerServer.exe', $stdout, 0));
    }

    public function testExitCodeThrows(): void
    {
        $this->expectException(ProcessQueryException::class);

        TasklistQuery::imageIsRunning('Game.exe', '', 1);
    }

    public function testNoRowIsNotRunning(): void
    {
        self::assertFalse(TasklistQuery::imageIsRunning('Game.exe', "INFO: No tasks\n", 0));
    }

    public function testLongImageNameMatchesTheWholeField(): void
    {
        $name   = 'VeryLongGameServerExecutable.exe';
        $stdout = '"' . $name . '","99","Console","1","1 K"' . "\n";

        self::assertTrue(TasklistQuery::imageIsRunning($name, $stdout, 0));
    }
}
