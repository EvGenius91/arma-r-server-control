<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\State\PendingStart;
use App\ServerControl\State\StateStoreInterface;

final class MemoryState implements StateStoreInterface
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
