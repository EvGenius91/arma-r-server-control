<?php

declare(strict_types=1);

namespace App\ServerControl\Process;

use function explode;
use function str_getcsv;
use function str_replace;
use function strcasecmp;
use function trim;

final class TasklistQuery
{
    public static function imageIsRunning(string $exeName, string $stdout, int $exitCode): bool
    {
        if ($exitCode !== 0) {
            throw new ProcessQueryException('tasklist exited ' . $exitCode);
        }

        $image = str_replace('"', '', $exeName);
        foreach (explode("\n", $stdout) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $row = str_getcsv($line);
            if (isset($row[0]) && strcasecmp($row[0], $image) === 0) {
                return true;
            }
        }

        return false;
    }
}
