<?php

declare(strict_types=1);

namespace App\ServerControl\Backend;

final readonly class PendingCommand
{
    public function __construct(
        public string $uid,
        public string $type,
    ) {
    }
}
