<?php

declare(strict_types=1);

namespace App\ServerControl\Process;

use function exec;
use function implode;
use function str_replace;

final class WindowsProcessGateway implements ProcessGatewayInterface
{
    public function isRunning(string $exeName): bool
    {
        $image    = str_replace('"', '', $exeName);
        $output   = [];
        $exitCode = 1;
        $lastLine = exec('tasklist /FO CSV /NH /FI "IMAGENAME eq ' . $image . '"', $output, $exitCode);
        if ($lastLine === false) {
            throw new ProcessQueryException('tasklist failed');
        }

        return TasklistQuery::imageIsRunning($exeName, implode("\n", $output), $exitCode);
    }

    public function kill(string $exeName): void
    {
        exec('taskkill /F /IM "' . $this->image($exeName) . '"');
    }

    public function startBat(string $batPath): bool
    {
        $exitCode = 0;
        exec(BatStartLine::command($batPath), $output, $exitCode);

        return $exitCode === 0;
    }

    private function image(string $exeName): string
    {
        return str_replace('"', '', $exeName);
    }
}
