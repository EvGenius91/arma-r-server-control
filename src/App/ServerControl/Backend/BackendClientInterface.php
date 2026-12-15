<?php

declare(strict_types=1);

namespace App\ServerControl\Backend;

interface BackendClientInterface
{
    /** @throws BackendException */
    public function getPendingStart(): ?PendingCommand;

    /** @throws BackendException */
    public function reportStart(StartReport $report): void;
}
