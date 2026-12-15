<?php

declare(strict_types=1);

namespace App\ServerControl;

interface ClockInterface
{
    public function now(): float;
}
