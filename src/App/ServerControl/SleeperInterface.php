<?php

declare(strict_types=1);

namespace App\ServerControl;

interface SleeperInterface
{
    public function sleep(int $seconds): void;
}
