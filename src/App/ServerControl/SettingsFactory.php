<?php

declare(strict_types=1);

namespace App\ServerControl;

use function array_key_exists;
use function is_array;

final class SettingsFactory
{
    /** @param array<string, mixed> $config */
    public function __invoke(array $config): Settings
    {
        $section = $config['server-control'] ?? [];
        if (! is_array($section)) {
            $section = [];
        }

        return new Settings(
            (string) ($section['backend_base_url'] ?? ''),
            (string) ($section['bat_path'] ?? ''),
            (string) ($section['exe_name'] ?? ''),
            array_key_exists('wait_timeout_seconds', $section)
                ? (int) $section['wait_timeout_seconds']
                : 180,
        );
    }
}
