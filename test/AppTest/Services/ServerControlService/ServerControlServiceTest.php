<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService;

use App\Contracts\BackendService\Dto\PendingCommand;
use App\Contracts\ServerControlService\Dto\Settings;
use App\Contracts\StateService\Dto\PendingStart;
use App\Contracts\StateService\Enums\Phase;
use App\Services\ProcessService\BatFile;
use App\Services\ServerControlService\ServerControlService;
use AppTest\Services\ServerControlService\Double\ManualClock;
use AppTest\Services\ServerControlService\Double\MemoryState;
use AppTest\Services\ServerControlService\Double\SpyBackend;
use AppTest\Services\ServerControlService\Double\SpyLock;
use AppTest\Services\ServerControlService\Double\SpyLogger;
use AppTest\Services\ServerControlService\Double\SpyProcess;
use AppTest\Services\ServerControlService\Double\Trace;
use PHPUnit\Framework\TestCase;

use function array_search;
use function sys_get_temp_dir;
use function touch;
use function uniqid;

final class ServerControlServiceTest extends TestCase
{
    public function testNoCommand(): void
    {
        $harness = $this->harness();

        self::assertSame(0, $harness['pass']->run());
        self::assertSame(0, $harness['process']->starts);
        self::assertSame(0, $harness['process']->kills);
        self::assertContains('poll-empty', $harness['logger']->events);
    }

    public function testLockBusy(): void
    {
        $harness = $this->harness(lockBusy: true);

        self::assertSame(0, $harness['pass']->run());
        self::assertSame(0, $harness['backend']->polls);
    }

    public function testStartWhenExeAlreadyGone(): void
    {
        $bat     = $this->batFile();
        $harness = $this->harness(
            pending: new PendingCommand('u1', 'Start'),
            batPath: $bat,
        );

        self::assertSame(0, $harness['pass']->run());
        self::assertSame(1, $harness['process']->starts);
        self::assertSame('started', $harness['backend']->reports[0]->status);
        self::assertNull($harness['backend']->reports[0]->failReason);
        self::assertNull($harness['state']->state);
        self::assertSame(1, $harness['process']->writes);
        self::assertSame(
            BatFile::content('C:\Games\Server\Game.exe', ['-config "C:\Games\server.json"']),
            $harness['process']->lastWriteContent,
        );
        self::assertSame('save:waiting', $harness['trace']->events[0]);
        $runningAt = array_search('running', $harness['trace']->events, true);
        self::assertIsInt($runningAt);
        self::assertGreaterThan(0, $runningAt);
    }

    public function testExeExitsBeforeTimeout(): void
    {
        $harness                    = $this->harness(
            pending: new PendingCommand('u1', 'Start'),
            batPath: $this->batFile(),
        );
        $harness['process']->script = [true, false];

        $harness['pass']->run();

        self::assertSame(0, $harness['process']->kills);
        self::assertSame(1, $harness['process']->starts);
    }

    public function testTimeoutThenKillThenStart(): void
    {
        $harness                     = $this->harness(
            pending: new PendingCommand('u1', 'Start'),
            batPath: $this->batFile(),
            timeout: 2,
        );
        $harness['process']->running = true;

        $harness['pass']->run();

        self::assertSame(1, $harness['process']->kills);
        self::assertSame(2, $harness['clock']->slept);
        self::assertSame(1, $harness['process']->starts);
    }

    public function testKillDoesNotClearExe(): void
    {
        $harness                              = $this->harness(
            pending: new PendingCommand('u1', 'Start'),
            batPath: $this->batFile(),
            timeout: 0,
        );
        $harness['process']->running          = true;
        $harness['process']->runningAfterKill = true;

        self::assertSame(1, $harness['pass']->run());
        self::assertSame(0, $harness['process']->starts);
        self::assertSame('exe_still_running', $harness['backend']->reports[0]->failReason);
        self::assertNull($harness['state']->state);
    }

    public function testWriteBatFailureReportsStartFailed(): void
    {
        $harness                     = $this->harness(pending: new PendingCommand('u1', 'Start'));
        $harness['process']->writeOk = false;

        $harness['pass']->run();

        self::assertSame(0, $harness['process']->starts);
        self::assertSame(1, $harness['process']->writes);
        self::assertSame('start_failed', $harness['backend']->reports[0]->failReason);
    }

    public function testStartRejected(): void
    {
        $harness                     = $this->harness(
            pending: new PendingCommand('u1', 'Start'),
            batPath: $this->batFile(),
        );
        $harness['process']->startOk = false;

        self::assertSame(1, $harness['pass']->run());
        self::assertSame('start_failed', $harness['backend']->reports[0]->failReason);
    }

    public function testUnknownType(): void
    {
        $harness = $this->harness(pending: new PendingCommand('u1', 'Stop'), batPath: $this->batFile());

        self::assertSame(1, $harness['pass']->run());
        self::assertNotContains('running', $harness['trace']->events);
        self::assertSame('unknown_command', $harness['backend']->reports[0]->failReason);
    }

    public function testResumeWaitingDoesNotPoll(): void
    {
        $harness                 = $this->harness(batPath: $this->batFile());
        $harness['state']->state = new PendingStart('u1', Phase::Waiting, null, null);

        $harness['pass']->run();

        self::assertSame(0, $harness['backend']->polls);
        self::assertSame(1, $harness['process']->starts);
    }

    public function testResumedWaitingUsesAFreshTimeout(): void
    {
        $harness                     = $this->harness(batPath: $this->batFile(), timeout: 0);
        $harness['state']->state     = new PendingStart('u1', Phase::Waiting, null, null);
        $harness['process']->running = true;

        $harness['pass']->run();

        self::assertSame(0, $harness['clock']->slept);
        self::assertSame(1, $harness['process']->kills);
        self::assertSame(1, $harness['process']->starts);
    }

    public function testLaunchingWithLiveExeDoesNotKillOrStart(): void
    {
        $harness                     = $this->harness(batPath: $this->batFile());
        $harness['state']->state     = new PendingStart('u1', Phase::Launching, null, null);
        $harness['process']->running = true;

        self::assertSame(0, $harness['pass']->run());
        self::assertSame(0, $harness['process']->kills);
        self::assertSame(0, $harness['process']->starts);
        self::assertSame(0, $harness['process']->writes);
        self::assertSame('started', $harness['backend']->reports[0]->status);
    }

    public function testLaunchingWithoutExeStartsOnce(): void
    {
        $harness                 = $this->harness(batPath: $this->batFile());
        $harness['state']->state = new PendingStart('u1', Phase::Launching, null, null);

        $harness['pass']->run();

        self::assertSame(1, $harness['process']->starts);
        self::assertSame(0, $harness['process']->writes);
    }

    public function testReportingOnlySendsReport(): void
    {
        $harness                 = $this->harness();
        $harness['state']->state = new PendingStart('u1', Phase::Reporting, 'failed', 'start_failed');

        self::assertSame(1, $harness['pass']->run());
        self::assertCount(1, $harness['backend']->reports);
        self::assertSame('failed', $harness['backend']->reports[0]->status);
        self::assertSame('start_failed', $harness['backend']->reports[0]->failReason);
        self::assertSame(0, $harness['process']->starts);
        self::assertSame(0, $harness['process']->kills);
        self::assertNull($harness['state']->state);
    }

    public function testPollTransportFailureWritesNoState(): void
    {
        $harness = $this->harness(throwOnPoll: true);

        self::assertSame(1, $harness['pass']->run());
        self::assertNotContains('save:waiting', $harness['trace']->events);
        self::assertContains('network-error', $harness['logger']->events);
        self::assertContains('down', $harness['logger']->details);
    }

    public function testProcessQueryFailureDoesNotStart(): void
    {
        $harness                       = $this->harness(
            pending: new PendingCommand('u1', 'Start'),
            batPath: $this->batFile(),
        );
        $harness['process']->failQuery = true;

        self::assertSame(1, $harness['pass']->run());
        self::assertSame(0, $harness['process']->starts);
    }

    public function testRejectedReportKeepsState(): void
    {
        $harness                 = $this->harness(throwOnReport: true);
        $harness['state']->state = new PendingStart('u1', Phase::Reporting, 'started', null);

        self::assertSame(1, $harness['pass']->run());
        self::assertNotNull($harness['state']->state);
        self::assertSame(Phase::Reporting, $harness['state']->state->phase);
    }

    /**
     * @return array{
     *     pass: ServerControlService,
     *     backend: SpyBackend,
     *     process: SpyProcess,
     *     state: MemoryState,
     *     logger: SpyLogger,
     *     clock: ManualClock,
     *     trace: Trace
     * }
     */
    private function harness(
        ?PendingCommand $pending = null,
        ?string $batPath = null,
        int $timeout = 180,
        bool $lockBusy = false,
        bool $throwOnPoll = false,
        bool $throwOnReport = false,
    ): array {
        $trace   = new Trace();
        $backend = new SpyBackend($pending, $throwOnPoll, $throwOnReport);
        $process = new SpyProcess($trace);
        $state   = new MemoryState($trace);
        $logger  = new SpyLogger();
        $clock   = new ManualClock();
        $pass    = new ServerControlService(
            new Settings(
                'http://127.0.0.1:8098',
                'C:\Games\Server\Game.exe',
                ['-config "C:\Games\server.json"'],
                'Game.exe',
                $timeout,
            ),
            $backend,
            $process,
            $state,
            new SpyLock($lockBusy),
            $logger,
            $clock,
            $batPath ?? $this->batFile(),
        );

        return [
            'pass'    => $pass,
            'backend' => $backend,
            'process' => $process,
            'state'   => $state,
            'logger'  => $logger,
            'clock'   => $clock,
            'trace'   => $trace,
        ];
    }

    private function batFile(): string
    {
        $path = sys_get_temp_dir() . '/server-control-' . uniqid('', true) . '.bat';
        touch($path);

        return $path;
    }
}
