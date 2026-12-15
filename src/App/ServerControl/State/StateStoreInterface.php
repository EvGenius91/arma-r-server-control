<?php

declare(strict_types=1);

namespace App\ServerControl\State;

interface StateStoreInterface
{
    public function load(): ?PendingStart;

    public function save(PendingStart $state): void;

    public function delete(): void;
}
