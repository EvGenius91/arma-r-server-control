<?php

declare(strict_types=1);

namespace App\Services\StateService;

use App\Contracts\StateService\StateServiceInterface;
use App\Services\ServerControlService\WorkingDirectory;
use Psr\Container\ContainerInterface;

/**
 * Файл `data/pending-start.json` в каталоге запуска.
 */
final class StateServiceFactory
{
    public function __invoke(ContainerInterface $container): StateServiceInterface
    {
        return new StateService(WorkingDirectory::path() . '/data/pending-start.json');
    }
}
