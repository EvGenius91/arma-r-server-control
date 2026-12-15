<?php

declare(strict_types=1);

namespace AppTest\ServerControl\Double;

use App\ServerControl\RunLoggerInterface;

final class SpyLogger implements RunLoggerInterface
{
    /** @var list<string> */
    public array $events = [];

    /** @var list<string> */
    public array $details = [];

    public function log(?string $uid, string $event, ?string $detail = null): void
    {
        $this->events[] = $event;
        if ($detail !== null) {
            $this->details[] = $detail;
        }
    }
}
