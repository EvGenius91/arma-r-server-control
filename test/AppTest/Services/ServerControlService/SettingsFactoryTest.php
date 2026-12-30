<?php

declare(strict_types=1);

namespace AppTest\Services\ServerControlService;

use App\Contracts\ServerControlService\Dto\Settings;
use App\Services\ServerControlService\SettingsFactory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SettingsFactoryTest extends TestCase
{
    public function testReadsServerControlKey(): void
    {
        $settings = (new SettingsFactory())->__invoke([
            'server-control' => [
                'backend_base_url'     => 'http://127.0.0.1:8098',
                'game_exe_path'        => 'C:\Games\Server\Game.exe',
                'game_args'            => ['-config "C:\Games\server.json"', '-maxFPS 60'],
                'exe_name'             => 'Game.exe',
                'wait_timeout_seconds' => 15,
            ],
        ]);

        self::assertInstanceOf(Settings::class, $settings);
        self::assertSame('http://127.0.0.1:8098', $settings->backendBaseUrl);
        self::assertSame('C:\Games\Server\Game.exe', $settings->gameExePath);
        self::assertSame(['-config "C:\Games\server.json"', '-maxFPS 60'], $settings->gameArgs);
        self::assertSame('Game.exe', $settings->exeName);
        self::assertSame(15, $settings->waitTimeoutSeconds);
    }

    public function testDefaultsTimeoutAndEmptyArgsWhenMissing(): void
    {
        $settings = (new SettingsFactory())->__invoke([
            'server-control' => [
                'backend_base_url' => 'http://127.0.0.1:8098',
                'game_exe_path'    => 'C:\Games\Server\Game.exe',
                'exe_name'         => 'Game.exe',
            ],
        ]);

        self::assertSame([], $settings->gameArgs);
        self::assertSame(180, $settings->waitTimeoutSeconds);
    }

    public function testRejectsNonStringArg(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('game_args must be a list of strings');

        (new SettingsFactory())->__invoke([
            'server-control' => [
                'backend_base_url' => 'http://127.0.0.1:8098',
                'game_exe_path'    => 'C:\Games\Server\Game.exe',
                'game_args'        => ['-maxFPS', 60],
                'exe_name'         => 'Game.exe',
            ],
        ]);
    }
}
