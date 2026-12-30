<?php

declare(strict_types=1);

namespace App\Services\ServerControlService;

use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\BackendService\Dto\StartReport;
use App\Contracts\BackendService\Exceptions\BackendException;
use App\Contracts\ClockService\ClockServiceInterface;
use App\Contracts\LockService\LockServiceInterface;
use App\Contracts\LogService\LogServiceInterface;
use App\Contracts\ProcessService\Exceptions\ProcessQueryException;
use App\Contracts\ProcessService\ProcessServiceInterface;
use App\Contracts\ServerControlService\Dto\Settings;
use App\Contracts\ServerControlService\ServerControlServiceInterface;
use App\Contracts\StateService\Dto\PendingStart;
use App\Contracts\StateService\Enums\Phase;
use App\Contracts\StateService\StateServiceInterface;
use App\Services\ProcessService\BatFile;

/**
 * Один проход планировщика: опрос, ожидание exe, запуск bat и отчёт.
 */
final readonly class ServerControlService implements ServerControlServiceInterface
{
    /**
     * @param Settings $settings Пути, имя exe и таймаут из локального конфига.
     * @param BackendServiceInterface $backend Очередь `serverControl` на бекенде.
     * @param ProcessServiceInterface $processes tasklist, taskkill и запуск bat.
     * @param StateServiceInterface $state Файл незавершённого старта.
     * @param LockServiceInterface $lock Не даёт двум проходам идти вместе.
     * @param LogServiceInterface $logger Строки `data/server-control.log`.
     * @param ClockServiceInterface $clock Время ожидания exe и пауза между проверками.
     * @param string $batPath Путь сформированного bat, обычно `data/start.bat`.
     */
    public function __construct(
        private Settings $settings,
        private BackendServiceInterface $backend,
        private ProcessServiceInterface $processes,
        private StateServiceInterface $state,
        private LockServiceInterface $lock,
        private LogServiceInterface $logger,
        private ClockServiceInterface $clock,
        private string $batPath,
    ) {
    }

    /**
     * {@inheritdoc}
     */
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

    /**
     * Продолжает сохранённую фазу или забирает новую команду.
     *
     * @return int Код выхода, когда отчёт уже отправлен или опрос не дал фазу.
     */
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

    /**
     * Опрашивает бекенд один раз и записывает `waiting` до любого вызова процесса.
     *
     * @return PendingStart|int Фаза для продолжения или код выхода, если фазы нет.
     */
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

    /**
     * Ждёт исчезновения exe. Таймаут считается заново при каждом входе в `waiting`.
     *
     * @throws ProcessQueryException Tasklist не ответил. Проход останавливается до запуска bat.
     */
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

            $this->clock->sleep(1);
        }

        if ($this->processes->isRunning($this->settings->exeName)) {
            return $this->saveReport($state->uid, 'failed', 'exe_still_running');
        }

        $content = BatFile::content($this->settings->gameExePath, $this->settings->gameArgs);
        if (! $this->processes->writeBat($this->batPath, $content)) {
            return $this->saveReport($state->uid, 'failed', 'start_failed');
        }
        $this->logger->log($state->uid, 'write-bat');

        $next = new PendingStart($state->uid, Phase::Launching, null, null);
        $this->state->save($next);

        return $next;
    }

    /**
     * Запускает bat, только если exe ещё не виден. Файл `launching` пишется раньше, в `wait`.
     *
     * @throws ProcessQueryException Tasklist не ответил.
     */
    private function launch(PendingStart $state): PendingStart
    {
        if ($this->processes->isRunning($this->settings->exeName)) {
            return $this->saveReport($state->uid, 'started', null);
        }

        $this->logger->log($state->uid, 'start');
        if (! $this->processes->startBat($this->batPath)) {
            return $this->saveReport($state->uid, 'failed', 'start_failed');
        }

        return $this->saveReport($state->uid, 'started', null);
    }

    /**
     * Отправляет сохранённый исход. При сбое сети файл состояния остаётся.
     *
     * @return int 0 для доставленного `started`, иначе 1.
     */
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

    /** Переводит команду в фазу `reporting` с уже известным исходом. */
    private function saveReport(string $uid, string $status, ?string $failReason): PendingStart
    {
        $state = new PendingStart($uid, Phase::Reporting, $status, $failReason);
        $this->state->save($state);

        return $state;
    }
}
