<?php

declare(strict_types=1);

namespace App\ServerControl;

final readonly class Settings
{
    public function __construct(
        public string $backendBaseUrl,
        public string $batPath,
        public string $exeName,
        public int $waitTimeoutSeconds,
    ) {
    }
}
