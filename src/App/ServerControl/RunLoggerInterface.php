<?php

declare(strict_types=1);

namespace App\ServerControl;

interface RunLoggerInterface
{
    public function log(?string $uid, string $event, ?string $detail = null): void;
}
