<?php

declare(strict_types=1);

namespace App;

use App\Console\RunCommand;
use App\Console\RunCommandFactory;
use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\ClockService\ClockServiceInterface;
use App\Contracts\LockService\LockServiceInterface;
use App\Contracts\LogService\LogServiceInterface;
use App\Contracts\ProcessService\ProcessServiceInterface;
use App\Contracts\ServerControlService\Dto\Settings;
use App\Contracts\ServerControlService\ServerControlServiceInterface;
use App\Contracts\StateService\StateServiceInterface;
use App\Services\BackendService\BackendServiceFactory;
use App\Services\ClockService\ClockService;
use App\Services\LockService\LockServiceFactory;
use App\Services\LogService\LogServiceFactory;
use App\Services\ProcessService\ProcessService;
use App\Services\ServerControlService\ServerControlServiceFactory;
use App\Services\ServerControlService\SettingsContainerFactory;
use App\Services\StateService\StateServiceFactory;

/**
 * The configuration provider for the App module
 *
 * @see https://docs.laminas.dev/laminas-component-installer/
 */
class ConfigProvider
{
    /**
     * Returns the configuration array
     *
     * To add a bit of a structure, each section is defined in a separate
     * method which returns an array with its configuration.
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'templates'    => $this->getTemplates(),
            'laminas-cli'  => [
                'commands' => [
                    'server-control:run' => RunCommand::class,
                ],
            ],
        ];
    }

    /**
     * Returns the container dependencies
     */
    public function getDependencies(): array
    {
        return [
            'invokables' => [
                Handler\PingHandler::class     => Handler\PingHandler::class,
                ProcessServiceInterface::class => ProcessService::class,
                ClockServiceInterface::class   => ClockService::class,
            ],
            'factories'  => [
                Handler\HomePageHandler::class       => Handler\HomePageHandlerFactory::class,
                Settings::class                      => SettingsContainerFactory::class,
                BackendServiceInterface::class       => BackendServiceFactory::class,
                StateServiceInterface::class         => StateServiceFactory::class,
                LockServiceInterface::class          => LockServiceFactory::class,
                LogServiceInterface::class           => LogServiceFactory::class,
                ServerControlServiceInterface::class => ServerControlServiceFactory::class,
                RunCommand::class                    => RunCommandFactory::class,
            ],
        ];
    }

    /**
     * Returns the templates configuration
     */
    public function getTemplates(): array
    {
        return [
            'paths' => [
                'app'    => ['templates/app'],
                'error'  => ['templates/error'],
                'layout' => ['templates/layout'],
            ],
        ];
    }
}
