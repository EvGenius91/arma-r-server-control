<?php

declare(strict_types=1);

namespace App\Services\BackendService\Contracts;

use App\Contracts\BackendService\Exceptions\BackendException;

/**
 * POST тела JSON-RPC и сырой ответ HTTP.
 */
interface HttpTransportInterface
{
    /**
     * @param string $url Полный URL метода.
     * @param string $body Тело запроса.
     * @param int $timeoutSeconds Предел ожидания ответа.
     * @return array{status: int, body: string}
     * @throws BackendException Соединение не установлено.
     */
    public function post(string $url, string $body, int $timeoutSeconds): array;
}
