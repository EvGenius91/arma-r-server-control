<?php

declare(strict_types=1);

namespace App\Services\LogService;

use App\Contracts\LogService\LogServiceInterface;
use App\Services\ServerControlService\WorkingDirectory;
use Psr\Container\ContainerInterface;

/**
 * Файл `data/server-control.log` в каталоге запуска.
 */
final class LogServiceFactory
{
    public function __invoke(ContainerInterface $container): LogServiceInterface
    {
        return new LogService(WorkingDirectory::path() . '/data/server-control.log');
    }
}
