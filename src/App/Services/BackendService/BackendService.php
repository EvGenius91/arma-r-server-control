<?php

declare(strict_types=1);

namespace App\Services\BackendService;

use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\BackendService\Dto\PendingCommand;
use App\Contracts\BackendService\Dto\StartReport;
use App\Contracts\BackendService\Exceptions\BackendException;
use App\Services\BackendService\Contracts\HttpTransportInterface;
use JsonException;
use stdClass;

use function array_key_exists;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Клиент методов `serverControl@getPendingStart` и `serverControl@reportStart`.
 */
final readonly class BackendService implements BackendServiceInterface
{
    /** Предел одного HTTP-запроса, секунды. */
    private const int TIMEOUT_SECONDS = 10;

    /**
     * @param HttpTransportInterface $transport POST без разбора JSON-RPC.
     * @param string $url Полный URL `/api/v1/endpoint`.
     */
    public function __construct(
        private HttpTransportInterface $transport,
        private string $url,
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function getPendingStart(): ?PendingCommand
    {
        $result  = $this->call('serverControl@getPendingStart', []);
        $command = $result['command'] ?? null;
        if ($command === null) {
            return null;
        }

        if (
            ! is_array($command)
            || ! isset($command['uid'], $command['type'])
            || ! is_string($command['uid'])
            || ! is_string($command['type'])
        ) {
            throw new BackendException('Malformed command');
        }

        return new PendingCommand($command['uid'], $command['type']);
    }

    /**
     * {@inheritdoc}
     */
    public function reportStart(StartReport $report): void
    {
        $this->call('serverControl@reportStart', [
            'uid'        => $report->uid,
            'status'     => $report->status,
            'failReason' => $report->failReason,
        ]);
    }

    /**
     * Пустые параметры уходят объектом `{}`. В исключение попадает код, текст или `failReason`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     * @throws BackendException HTTP вне 2xx, битый JSON, JSON-RPC error или результат не Ok.
     */
    private function call(string $method, array $params): array
    {
        $payload = json_encode([
            'jsonrpc' => '2.0',
            'id'      => 1,
            'method'  => $method,
            'params'  => $params === [] ? new stdClass() : $params,
        ], JSON_THROW_ON_ERROR);

        $response = $this->transport->post($this->url, $payload, self::TIMEOUT_SECONDS);
        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new BackendException('HTTP ' . $response['status']);
        }

        try {
            $decoded = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new BackendException('Invalid JSON', 0, $exception);
        }

        if (! is_array($decoded) || array_key_exists('error', $decoded)) {
            $error   = is_array($decoded) ? ($decoded['error'] ?? null) : null;
            $message = is_array($error) ? (string) ($error['message'] ?? 'JSON-RPC error') : 'JSON-RPC error';
            $code    = is_array($error) && isset($error['code']) ? (string) $error['code'] : '';
            $detail  = trim($code . ' ' . $message);

            throw new BackendException($detail !== '' ? $detail : 'JSON-RPC error');
        }

        $result = $decoded['result'] ?? null;
        if (! is_array($result) || ($result['status'] ?? null) !== 'Ok') {
            $reason = is_array($result) ? (string) ($result['failReason'] ?? 'Result is not Ok') : 'Result is not Ok';

            throw new BackendException($reason);
        }

        return $result;
    }
}
