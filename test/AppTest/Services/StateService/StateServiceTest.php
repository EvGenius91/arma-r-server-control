<?php

declare(strict_types=1);

namespace AppTest\Services\StateService;

use App\Contracts\StateService\Dto\PendingStart;
use App\Contracts\StateService\Enums\Phase;
use App\Services\StateService\StateService;
use PHPUnit\Framework\TestCase;

use function mkdir;
use function sys_get_temp_dir;
use function uniqid;

final class StateServiceTest extends TestCase
{
    public function testRoundTripAndDelete(): void
    {
        $path  = $this->tempPath('pending-start.json');
        $store = new StateService($path);
        $state = new PendingStart('u1', Phase::Reporting, 'failed', 'start_failed');

        self::assertNull($store->load());

        $store->save($state);
        $loaded = $store->load();

        self::assertNotNull($loaded);
        self::assertSame('u1', $loaded->uid);
        self::assertSame(Phase::Reporting, $loaded->phase);
        self::assertSame('failed', $loaded->reportStatus);
        self::assertSame('start_failed', $loaded->failReason);

        $store->delete();
        self::assertNull($store->load());
    }

    private function tempPath(string $name): string
    {
        $dir = sys_get_temp_dir() . '/server-control-' . uniqid('', true);
        mkdir($dir);

        return $dir . '/' . $name;
    }
}
