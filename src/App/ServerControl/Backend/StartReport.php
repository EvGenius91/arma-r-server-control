<?php

declare(strict_types=1);

namespace App\ServerControl\Backend;

final readonly class StartReport
{
    public function __construct(
        public string $uid,
        public string $status,
        public ?string $failReason,
    ) {
    }
}
