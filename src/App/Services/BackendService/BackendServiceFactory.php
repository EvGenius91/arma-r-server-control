<?php

declare(strict_types=1);

namespace App\Services\BackendService;

use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\ServerControlService\Dto\Settings;
use Psr\Container\ContainerInterface;

use function assert;
use function rtrim;

/**
 * JSON-RPC клиент на `{backend}/api/v1/endpoint`.
 */
final class BackendServiceFactory
{
    public function __invoke(ContainerInterface $container): BackendServiceInterface
    {
        $settings = $container->get(Settings::class);
        assert($settings instanceof Settings);

        return new BackendService(
            new CurlHttpTransport(),
            rtrim($settings->backendBaseUrl, '/') . '/api/v1/endpoint',
        );
    }
}
