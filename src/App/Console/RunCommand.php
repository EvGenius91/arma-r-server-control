<?php

declare(strict_types=1);

namespace App\Console;

use App\Contracts\ServerControlService\ServerControlServiceInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Команда планировщика `server-control:run`.
 */
final class RunCommand extends Command
{
    /** @param ServerControlServiceInterface $pass Один проход опроса, ожидания и запуска. */
    public function __construct(private readonly ServerControlServiceInterface $pass)
    {
        parent::__construct('server-control:run');
    }

    /**
     * Запускает проход и возвращает его код выхода.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->pass->run();
    }
}
