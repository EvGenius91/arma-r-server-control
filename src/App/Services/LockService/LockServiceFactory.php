<?php

declare(strict_types=1);

namespace App\Services\LockService;

use App\Contracts\LockService\LockServiceInterface;
use App\Services\ServerControlService\WorkingDirectory;
use Psr\Container\ContainerInterface;

/**
 * Файл `data/poll.lock` в каталоге запуска.
 */
final class LockServiceFactory
{
    public function __invoke(ContainerInterface $container): LockServiceInterface
    {
        return new LockService(WorkingDirectory::path() . '/data/poll.lock');
    }
}
