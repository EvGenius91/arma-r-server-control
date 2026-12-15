<?php

declare(strict_types=1);

namespace App\ServerControl\Process;

interface ProcessGatewayInterface
{
    public function isRunning(string $exeName): bool;

    public function kill(string $exeName): void;

    public function startBat(string $batPath): bool;
}
