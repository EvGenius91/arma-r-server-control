<?php

declare(strict_types=1);

namespace AppTest\Services\BackendService;

use App\Services\BackendService\Contracts\HttpTransportInterface;

final class FakeTransport implements HttpTransportInterface
{
    public string $lastUrl  = '';
    public string $lastBody = '';
    public int $lastTimeout = 0;

    public function __construct(
        public int $status = 200,
        public string $body = '',
    ) {
    }

    public function post(string $url, string $body, int $timeoutSeconds): array
    {
        $this->lastUrl     = $url;
        $this->lastBody    = $body;
        $this->lastTimeout = $timeoutSeconds;

        return ['status' => $this->status, 'body' => $this->body];
    }
}
