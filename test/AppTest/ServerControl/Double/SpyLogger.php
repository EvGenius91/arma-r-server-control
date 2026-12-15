<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\RunLoggerInterface;

final class SpyLogger implements RunLoggerInterface
{
    /** @var list<string> */
    public array $events = [];

    public function log(?string $uid, string $event): void
    {
        $this->events[] = $event;
    }
}
