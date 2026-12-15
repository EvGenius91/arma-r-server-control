<?php

declare(strict_types=1);

namespace App\ServerControl\State;

final readonly class PendingStart
{
    public function __construct(
        public string $uid,
        public Phase $phase,
        public ?string $reportStatus,
        public ?string $failReason,
    ) {
    }
}
