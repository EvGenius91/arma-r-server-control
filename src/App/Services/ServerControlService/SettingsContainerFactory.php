<?php

declare(strict_types=1);

namespace App\Services\ServerControlService;

use App\Contracts\ServerControlService\Dto\Settings;
use Psr\Container\ContainerInterface;

use function assert;
use function is_array;

/**
 * Кладёт {@see Settings} в контейнер из секции `server-control`.
 */
final class SettingsContainerFactory
{
    public function __invoke(ContainerInterface $container): Settings
    {
        $config = $container->get('config');
        assert(is_array($config));

        return (new SettingsFactory())($config);
    }
}
