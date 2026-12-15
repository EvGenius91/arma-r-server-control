<?php

declare(strict_types=1);

namespace App\ServerControl\Process;

use function exec;
use function implode;
use function str_ireplace;
use function str_replace;

final class WindowsProcessGateway implements ProcessGatewayInterface
{
    public function isRunning(string $exeName): bool
    {
        $image  = $this->image($exeName);
        $output = [];
        exec('tasklist /NH /FI "IMAGENAME eq ' . $image . '"', $output);

        return str_ireplace($image, '', implode("\n", $output)) !== implode("\n", $output);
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
