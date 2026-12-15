<?php

declare(strict_types=1);

namespace AppTest\ServerControl;

use App\ServerControl\RunCommand;
use App\ServerControl\RunPass;
use App\ServerControl\Settings;
use AppTest\ServerControl\Double\ManualClock;
use AppTest\ServerControl\Double\MemoryState;
use AppTest\ServerControl\Double\SpyBackend;
use AppTest\ServerControl\Double\SpyLock;
use AppTest\ServerControl\Double\SpyLogger;
use AppTest\ServerControl\Double\SpyProcess;
use AppTest\ServerControl\Double\Trace;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class RunCommandTest extends TestCase
{
    public function testReturnsPassExitCode(): void
    {
        $trace = new Trace();
        $pass  = new RunPass(
            new Settings('http://127.0.0.1:8098', '/tmp/unused.bat', 'Game.exe', 180),
            new SpyBackend(),
            new SpyProcess($trace),
            new MemoryState($trace),
            new SpyLock(),
            new SpyLogger(),
            new ManualClock(),
            new ManualClock(),
        );

        $command = new RunCommand($pass);

        self::assertSame(0, $command->run(new ArrayInput([]), new BufferedOutput()));
    }
}
