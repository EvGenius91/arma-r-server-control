<?php

declare(strict_types=1);

namespace App\Services\ProcessService;

use App\Contracts\ProcessService\Exceptions\ProcessQueryException;

use function explode;
use function str_getcsv;
use function str_replace;
use function strcasecmp;
use function trim;

/**
 * Разбор CSV-вывода `tasklist /FO CSV /NH`.
 */
final class TasklistQuery
{
    /**
     * Считает образ живым, если первое поле CSV совпало с именем без учёта регистра.
     *
     * @throws ProcessQueryException Код выхода tasklist не ноль.
     */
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
