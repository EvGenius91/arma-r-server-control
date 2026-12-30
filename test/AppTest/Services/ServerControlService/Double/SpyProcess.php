<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService\Double;

use App\Contracts\ProcessService\Exceptions\ProcessQueryException;
use App\Contracts\ProcessService\ProcessServiceInterface;

use function array_shift;

final class SpyProcess implements ProcessServiceInterface
{
    public int $kills                = 0;
    public int $starts               = 0;
    public int $writes               = 0;
    public bool $running             = false;
    public bool $runningAfterKill    = false;
    public bool $startOk             = true;
    public bool $writeOk             = true;
    public bool $failQuery           = false;
    public ?string $lastWriteContent = null;

    /** @var list<bool>|null */
    public ?array $script = null;

    public function __construct(private readonly Trace $trace)
    {
    }

    public function isRunning(string $exeName): bool
    {
        $this->trace->events[] = 'running';
        if ($this->failQuery) {
            throw new ProcessQueryException('tasklist failed');
        }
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

    public function writeBat(string $path, string $content): bool
    {
        $this->writes++;
        $this->lastWriteContent = $content;

        return $this->writeOk;
    }
}
