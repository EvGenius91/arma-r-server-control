<?php

declare(strict_types=1);

namespace App\ServerControl;

use App\ServerControl\Backend\BackendClientInterface;
use App\ServerControl\Backend\BackendException;
use App\ServerControl\Backend\StartReport;
use App\ServerControl\Process\ProcessGatewayInterface;
use App\ServerControl\Process\ProcessQueryException;
use App\ServerControl\State\PendingStart;
use App\ServerControl\State\Phase;
use App\ServerControl\State\StateStoreInterface;

use function is_file;

final class RunPass
{
    public function __construct(
        private readonly Settings $settings,
        private readonly BackendClientInterface $backend,
        private readonly ProcessGatewayInterface $processes,
        private readonly StateStoreInterface $state,
        private readonly RunLockInterface $lock,
        private readonly RunLoggerInterface $logger,
        private readonly ClockInterface $clock,
        private readonly SleeperInterface $sleeper,
    ) {
    }

    public function run(): int
    {
        if (! $this->lock->acquire()) {
            return 0;
        }

        try {
            return $this->pass();
        } catch (ProcessQueryException $exception) {
            $this->logger->log(null, 'network-error', $exception->getMessage());

            return 1;
        } finally {
            $this->lock->release();
        }
    }

    private function pass(): int
    {
        $state = $this->state->load();
        if ($state === null) {
            $state = $this->takeCommand();
            if (! $state instanceof PendingStart) {
                return $state;
            }
        }

        if ($state->phase === Phase::Waiting) {
            $state = $this->wait($state);
        }

        if ($state->phase === Phase::Launching) {
            $state = $this->launch($state);
        }

        return $this->report($state);
    }

    private function takeCommand(): PendingStart|int
    {
        try {
            $command = $this->backend->getPendingStart();
        } catch (BackendException $exception) {
            $this->logger->log(null, 'network-error', $exception->getMessage());

            return 1;
        }

        if ($command === null) {
            $this->logger->log(null, 'poll-empty');

            return 0;
        }

        if ($command->type !== 'Start') {
            $state = new PendingStart($command->uid, Phase::Reporting, 'failed', 'unknown_command');
            $this->state->save($state);

            return $state;
        }

        $state = new PendingStart($command->uid, Phase::Waiting, null, null);
        $this->state->save($state);

        return $state;
    }

    private function wait(PendingStart $state): PendingStart
    {
        $started       = $this->clock->now();
        $loggedWaiting = false;
        while ($this->processes->isRunning($this->settings->exeName)) {
            if ($this->clock->now() - $started >= $this->settings->waitTimeoutSeconds) {
                $this->logger->log($state->uid, 'taskkill');
                $this->processes->kill($this->settings->exeName);
                break;
            }

            if (! $loggedWaiting) {
                $this->logger->log($state->uid, 'waiting');
                $loggedWaiting = true;
            }

            $this->sleeper->sleep(1);
        }

        if ($this->processes->isRunning($this->settings->exeName)) {
            return $this->saveReport($state->uid, 'failed', 'exe_still_running');
        }

        if (! is_file($this->settings->batPath)) {
            return $this->saveReport($state->uid, 'failed', 'bat_not_found');
        }

        $next = new PendingStart($state->uid, Phase::Launching, null, null);
        $this->state->save($next);

        return $next;
    }

    private function launch(PendingStart $state): PendingStart
    {
        if ($this->processes->isRunning($this->settings->exeName)) {
            return $this->saveReport($state->uid, 'started', null);
        }

        $this->logger->log($state->uid, 'start');
        if (! $this->processes->startBat($this->settings->batPath)) {
            return $this->saveReport($state->uid, 'failed', 'start_failed');
        }

        return $this->saveReport($state->uid, 'started', null);
    }

    private function report(PendingStart $state): int
    {
        $this->logger->log($state->uid, 'report');
        try {
            $this->backend->reportStart(new StartReport(
                $state->uid,
                (string) $state->reportStatus,
                $state->failReason,
            ));
        } catch (BackendException $exception) {
            $this->logger->log($state->uid, 'network-error', $exception->getMessage());

            return 1;
        }

        $this->state->delete();

        return $state->reportStatus === 'started' ? 0 : 1;
    }

    private function saveReport(string $uid, string $status, ?string $failReason): PendingStart
    {
        $state = new PendingStart($uid, Phase::Reporting, $status, $failReason);
        $this->state->save($state);

        return $state;
    }
}
