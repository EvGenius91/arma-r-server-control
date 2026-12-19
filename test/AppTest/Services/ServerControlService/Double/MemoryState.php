<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService\Double;

use App\Contracts\StateService\Dto\PendingStart;
use App\Contracts\StateService\StateServiceInterface;

final class MemoryState implements StateServiceInterface
{
    public ?PendingStart $state = null;

    public function __construct(private readonly Trace $trace)
    {
    }

    public function load(): ?PendingStart
    {
        return $this->state;
    }

    public function save(PendingStart $state): void
    {
        $this->trace->events[] = 'save:' . $state->phase->value;
        $this->state           = $state;
    }

    public function delete(): void
    {
        $this->trace->events[] = 'delete';
        $this->state           = null;
    }
}
