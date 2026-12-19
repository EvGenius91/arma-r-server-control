<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService;

use App\Contracts\ServerControlService\Dto\Settings;
use App\Services\ServerControlService\SettingsFactory;
use PHPUnit\Framework\TestCase;

final class SettingsFactoryTest extends TestCase
{
    public function testReadsServerControlKey(): void
    {
        $settings = (new SettingsFactory())->__invoke([
            'server-control' => [
                'backend_base_url'     => 'http://127.0.0.1:8098',
                'bat_path'             => 'C:\\Games\\start.bat',
                'exe_name'             => 'Game.exe',
                'wait_timeout_seconds' => 15,
            ],
        ]);

        self::assertInstanceOf(Settings::class, $settings);
        self::assertSame('http://127.0.0.1:8098', $settings->backendBaseUrl);
        self::assertSame('C:\\Games\\start.bat', $settings->batPath);
        self::assertSame('Game.exe', $settings->exeName);
        self::assertSame(15, $settings->waitTimeoutSeconds);
    }

    public function testDefaultsTimeoutWhenMissing(): void
    {
        $settings = (new SettingsFactory())->__invoke([
            'server-control' => [
                'backend_base_url' => 'http://127.0.0.1:8098',
                'bat_path'         => 'C:\\Games\\start.bat',
                'exe_name'         => 'Game.exe',
            ],
        ]);

        self::assertSame(180, $settings->waitTimeoutSeconds);
    }
}
