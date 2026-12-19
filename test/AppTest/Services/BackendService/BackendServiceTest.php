<?php

declare(strict_types=1);

namespace AppTest\Services\BackendService;

use App\Contracts\BackendService\BackendServiceInterface;
use App\Contracts\BackendService\Dto\PendingCommand;
use App\Contracts\BackendService\Dto\StartReport;
use App\Contracts\BackendService\Exceptions\BackendException;
use App\Services\BackendService\BackendService;
use App\Services\BackendService\Contracts\HttpTransportInterface;
use PHPUnit\Framework\TestCase;

use function json_encode;

use const JSON_THROW_ON_ERROR;

final class BackendServiceTest extends TestCase
{
    private const URL = 'http://127.0.0.1:8098/api/v1/endpoint';

    public function testEmptyCommand(): void
    {
        $transport = new FakeTransport(body: self::envelope(
            '{"status":"Ok","failReason":null,"command":null}',
        ));
        $client    = $this->client($transport);

        self::assertNull($client->getPendingStart());
        self::assertSame(self::URL, $transport->lastUrl);
        self::assertSame(10, $transport->lastTimeout);
        self::assertStringContainsString('"method":"serverControl@getPendingStart"', $transport->lastBody);
    }

    public function testStartCommand(): void
    {
        $transport = new FakeTransport(body: self::envelope(json_encode([
            'status'     => 'Ok',
            'failReason' => null,
            'command'    => ['uid' => 'u1', 'type' => 'Start'],
        ], JSON_THROW_ON_ERROR)));
        $command   = $this->client($transport)->getPendingStart();

        self::assertInstanceOf(PendingCommand::class, $command);
        self::assertSame('u1', $command->uid);
        self::assertSame('Start', $command->type);
    }

    public function testErrorObjectThrows(): void
    {
        $transport = new FakeTransport(body: '{"jsonrpc":"2.0","id":1,"error":{"code":-32000,"message":"x"}}');

        $this->expectException(BackendException::class);
        $this->expectExceptionMessage('x');
        $this->client($transport)->getPendingStart();
    }

    public function testFailStatusThrows(): void
    {
        $transport = new FakeTransport(body: self::envelope(
            '{"status":"Fail","failReason":"nope","command":null}',
        ));

        $this->expectException(BackendException::class);
        $this->expectExceptionMessage('nope');
        $this->client($transport)->getPendingStart();
    }

    public function testHttpErrorThrows(): void
    {
        $transport = new FakeTransport(status: 500, body: '{}');

        $this->expectException(BackendException::class);
        $this->client($transport)->getPendingStart();
    }

    public function testReportPostsOutcome(): void
    {
        $transport = new FakeTransport(body: self::envelope('{"status":"Ok","failReason":null}'));
        $this->client($transport)->reportStart(new StartReport('u1', 'failed', 'bat_not_found'));

        self::assertStringContainsString('"method":"serverControl@reportStart"', $transport->lastBody);
        self::assertStringContainsString('"uid":"u1"', $transport->lastBody);
        self::assertStringContainsString('"status":"failed"', $transport->lastBody);
        self::assertStringContainsString('"failReason":"bat_not_found"', $transport->lastBody);
    }

    public function testReportFailThrows(): void
    {
        $transport = new FakeTransport(body: self::envelope('{"status":"Fail","failReason":"nope"}'));

        $this->expectException(BackendException::class);
        $this->client($transport)->reportStart(new StartReport('u1', 'started', null));
    }

    private static function envelope(string $resultJson): string
    {
        return '{"jsonrpc":"2.0","id":1,"result":' . $resultJson . '}';
    }

    private function client(HttpTransportInterface $transport): BackendServiceInterface
    {
        return new BackendService($transport, self::URL);
    }
}
