<?php

declare(strict_types=1);

namespace App\Console;

use App\Contracts\ServerControlService\ServerControlServiceInterface;
use Psr\Container\ContainerInterface;

use function assert;

/**
 * Берёт проход из контейнера. Пути и URL собирают фабрики сервисов.
 */
final class RunCommandFactory
{
    public function __invoke(ContainerInterface $container): RunCommand
    {
        $pass = $container->get(ServerControlServiceInterface::class);
        assert($pass instanceof ServerControlServiceInterface);

        return new RunCommand($pass);
    }
}
