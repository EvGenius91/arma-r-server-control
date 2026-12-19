<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService\Double;

use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\BackendService\Dto\PendingCommand;
use App\Contracts\BackendService\Dto\StartReport;
use App\Contracts\BackendService\Exceptions\BackendException;

final class SpyBackend implements BackendServiceInterface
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
