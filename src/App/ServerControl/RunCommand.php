<?php

declare(strict_types=1);

namespace App\ServerControl;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class RunCommand extends Command
{
    public function __construct(private readonly RunPass $pass)
    {
        parent::__construct('server-control:run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->pass->run();
    }
}
