<?php

declare(strict_types=1);

namespace App\ServerControl;

interface RunLockInterface
{
    public function acquire(): bool;

    public function release(): void;
}
