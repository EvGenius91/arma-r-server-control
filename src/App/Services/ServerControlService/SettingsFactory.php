<?php

declare(strict_types=1);

namespace App\Services\ServerControlService;

use App\Contracts\ServerControlService\Dto\Settings;
use InvalidArgumentException;

use function array_key_exists;
use function array_values;
use function is_array;
use function is_string;

/**
 * Собирает {@see Settings} из массива конфигурации Mezzio.
 */
final class SettingsFactory
{
    /**
     * Берёт секцию `server-control`. Пустой таймаут не подставляется: 180 только если ключа нет.
     *
     * @param array<string, mixed> $config
     */
    public function __invoke(array $config): Settings
    {
        $section = $config['server-control'] ?? [];
        if (! is_array($section)) {
            $section = [];
        }

        return new Settings(
            (string) ($section['backend_base_url'] ?? ''),
            (string) ($section['game_exe_path'] ?? ''),
            $this->args($section),
            (string) ($section['exe_name'] ?? ''),
            array_key_exists('wait_timeout_seconds', $section)
                ? (int) $section['wait_timeout_seconds']
                : 180,
        );
    }

    /**
     * Список строк аргументов. Отсутствие ключа — пустой список, иначе только строки.
     *
     * @param array<string, mixed> $section
     * @return list<string>
     */
    private function args(array $section): array
    {
        $args = $section['game_args'] ?? [];
        if (! is_array($args)) {
            throw new InvalidArgumentException('game_args must be a list of strings');
        }

        foreach ($args as $arg) {
            if (! is_string($arg)) {
                throw new InvalidArgumentException('game_args must be a list of strings');
            }
        }

        return array_values($args);
    }
}
