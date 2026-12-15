<?php

declare(strict_types=1);

namespace App\ServerControl\Backend;

interface HttpTransportInterface
{
    /**
     * @return array{status: int, body: string}
     * @throws BackendException
     */
    public function post(string $url, string $body, int $timeoutSeconds): array;
}
