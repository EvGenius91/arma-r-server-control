<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\Process\ProcessGatewayInterface;

use function array_shift;

final class SpyProcess implements ProcessGatewayInterface
{
    public int $kills             = 0;
    public int $starts            = 0;
    public bool $running          = false;
    public bool $runningAfterKill = false;
    public bool $startOk          = true;

    /** @var list<bool>|null */
    public ?array $script = null;

    public function __construct(private readonly Trace $trace)
    {
    }

    public function isRunning(string $exeName): bool
    {
        $this->trace->events[] = 'running';
        if ($this->script !== null) {
            $next = array_shift($this->script);

            return $next ?? false;
        }

        return $this->running;
    }

    public function kill(string $exeName): void
    {
        $this->kills++;
        $this->running = $this->runningAfterKill;
    }

    public function startBat(string $batPath): bool
    {
        $this->starts++;

        return $this->startOk;
    }
}
