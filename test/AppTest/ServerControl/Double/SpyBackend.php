<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\Backend\BackendClientInterface;
use App\ServerControl\Backend\BackendException;
use App\ServerControl\Backend\PendingCommand;
use App\ServerControl\Backend\StartReport;

final class SpyBackend implements BackendClientInterface
{
    public int $polls = 0;

    /** @var list<StartReport> */
    public array $reports = [];

    public function __construct(
        public ?PendingCommand $pending = null,
        public bool $throwOnPoll = false,
        public bool $throwOnReport = false,
    ) {
    }

    public function getPendingStart(): ?PendingCommand
    {
        $this->polls++;
        if ($this->throwOnPoll) {
            throw new BackendException('down');
        }

        return $this->pending;
    }

    public function reportStart(StartReport $report): void
    {
        if ($this->throwOnReport) {
            throw new BackendException('down');
        }

        $this->reports[] = $report;
    }
}
