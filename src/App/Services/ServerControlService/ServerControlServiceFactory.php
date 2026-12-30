<?php

declare(strict_types=1);

namespace App\Services\ServerControlService;

use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\ClockService\ClockServiceInterface;
use App\Contracts\LockService\LockServiceInterface;
use App\Contracts\LogService\LogServiceInterface;
use App\Contracts\ProcessService\ProcessServiceInterface;
use App\Contracts\ServerControlService\Dto\Settings;
use App\Contracts\ServerControlService\ServerControlServiceInterface;
use App\Contracts\StateService\StateServiceInterface;
use Psr\Container\ContainerInterface;

use function assert;

/**
 * Собирает проход из сервисов, уже лежащих в контейнере.
 */
final class ServerControlServiceFactory
{
    public function __invoke(ContainerInterface $container): ServerControlServiceInterface
    {
        $settings = $container->get(Settings::class);
        $backend  = $container->get(BackendServiceInterface::class);
        $process  = $container->get(ProcessServiceInterface::class);
        $state    = $container->get(StateServiceInterface::class);
        $lock     = $container->get(LockServiceInterface::class);
        $logger   = $container->get(LogServiceInterface::class);
        $clock    = $container->get(ClockServiceInterface::class);
        assert($settings instanceof Settings);
        assert($backend instanceof BackendServiceInterface);
        assert($process instanceof ProcessServiceInterface);
        assert($state instanceof StateServiceInterface);
        assert($lock instanceof LockServiceInterface);
        assert($logger instanceof LogServiceInterface);
        assert($clock instanceof ClockServiceInterface);

        return new ServerControlService(
            $settings,
            $backend,
            $process,
            $state,
            $lock,
            $logger,
            $clock,
            WorkingDirectory::path() . '/data/start.bat',
        );
    }
}
