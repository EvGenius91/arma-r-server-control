<?php

declare(strict_types=1);

namespace App\Services\ProcessService;

use App\Contracts\ProcessService\Exceptions\ProcessQueryException;
use App\Contracts\ProcessService\ProcessServiceInterface;

use function exec;
use function file_put_contents;
use function implode;
use function str_replace;

/**
 * Проверка и запуск процесса через `tasklist`, `taskkill` и `cmd`.
 */
final readonly class ProcessService implements ProcessServiceInterface
{
    /**
     * {@inheritdoc}
     */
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

    /**
     * {@inheritdoc}
     */
    public function kill(string $exeName): void
    {
        exec('taskkill /F /IM "' . $this->image($exeName) . '"');
    }

    /**
     * {@inheritdoc}
     */
    public function startBat(string $batPath): bool
    {
        $exitCode = 0;
        exec(BatStartLine::command($batPath), $output, $exitCode);

        return $exitCode === 0;
    }

    /**
     * {@inheritdoc}
     */
    public function writeBat(string $path, string $content): bool
    {
        return @file_put_contents($path, $content) !== false;
    }

    /** Убирает кавычки из имени образа перед подстановкой в команду. */
    private function image(string $exeName): string
    {
        return str_replace('"', '', $exeName);
    }
}
