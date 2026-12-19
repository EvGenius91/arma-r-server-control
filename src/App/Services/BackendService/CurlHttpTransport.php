<?php

declare(strict_types=1);

namespace App\Services\BackendService;

use App\Contracts\BackendService\Exceptions\BackendException;
use App\Services\BackendService\Contracts\HttpTransportInterface;

use function curl_close;
use function curl_error;
use function curl_exec;
use function curl_getinfo;
use function curl_init;
use function curl_setopt_array;

use const CURLINFO_RESPONSE_CODE;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_POST;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_TIMEOUT;

/**
 * HTTP-транспорт на curl. Код ответа не проверяет: это делает JSON-RPC клиент.
 */
final class CurlHttpTransport implements HttpTransportInterface
{
    /**
     * {@inheritdoc}
     */
    public function post(string $url, string $body, int $timeoutSeconds): array
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new BackendException('curl init failed');
        }

        curl_setopt_array($handle, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeoutSeconds,
        ]);

        $result = curl_exec($handle);
        if ($result === false) {
            $message = curl_error($handle);
            curl_close($handle);

            throw new BackendException($message);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        return [
            'status' => $status,
            'body'   => $result,
        ];
    }
}
