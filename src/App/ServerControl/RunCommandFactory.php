<?php

declare(strict_types=1);

namespace App\ServerControl;

use App\ServerControl\Backend\CurlHttpTransport;
use App\ServerControl\Backend\JsonRpcBackendClient;
use App\ServerControl\Process\WindowsProcessGateway;
use App\ServerControl\State\FileStateStore;
use Psr\Container\ContainerInterface;

use function assert;
use function getcwd;
use function is_array;
use function rtrim;

final class RunCommandFactory
{
    public function __invoke(ContainerInterface $container): RunCommand
    {
        $config = $container->get('config');
        assert(is_array($config));

        $settings = (new SettingsFactory())($config);
        $root     = getcwd();
        if ($root === false) {
            $root = '.';
        }

        $clock = new SystemClock();
        $pass  = new RunPass(
            $settings,
            new JsonRpcBackendClient(
                new CurlHttpTransport(),
                rtrim($settings->backendBaseUrl, '/') . '/api/v1/endpoint',
            ),
            new WindowsProcessGateway(),
            new FileStateStore($root . '/data/pending-start.json'),
            new FileRunLock($root . '/data/poll.lock'),
            new FileRunLogger($root . '/data/server-control.log'),
            $clock,
            $clock,
        );

        return new RunCommand($pass);
    }
}
