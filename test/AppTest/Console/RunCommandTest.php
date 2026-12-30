<?php

declare(strict_types=1);

namespace AppTest\Console;

use App\Console\RunCommand;
use App\Contracts\ServerControlService\Dto\Settings;
use App\Services\ServerControlService\ServerControlService;
use AppTest\Services\ServerControlService\Double\ManualClock;
use AppTest\Services\ServerControlService\Double\MemoryState;
use AppTest\Services\ServerControlService\Double\SpyBackend;
use AppTest\Services\ServerControlService\Double\SpyLock;
use AppTest\Services\ServerControlService\Double\SpyLogger;
use AppTest\Services\ServerControlService\Double\SpyProcess;
use AppTest\Services\ServerControlService\Double\Trace;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class RunCommandTest extends TestCase
{
    public function testReturnsPassExitCode(): void
    {
        $trace = new Trace();
        $pass  = new ServerControlService(
            new Settings(
                'http://127.0.0.1:8098',
                'C:\Games\Server\Game.exe',
                ['-config "C:\Games\server.json"'],
                'Game.exe',
                180,
            ),
            new SpyBackend(),
            new SpyProcess($trace),
            new MemoryState($trace),
            new SpyLock(),
            new SpyLogger(),
            new ManualClock(),
            '/tmp/unused-start.bat',
        );

        $command = new RunCommand($pass);

        self::assertSame(0, $command->run(new ArrayInput([]), new BufferedOutput()));
    }
}
