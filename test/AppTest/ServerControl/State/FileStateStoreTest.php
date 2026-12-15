<?php

declare(strict_types=1);

namespace AppTest\ServerControl\State;

use App\ServerControl\State\FileStateStore;
use App\ServerControl\State\PendingStart;
use App\ServerControl\State\Phase;
use PHPUnit\Framework\TestCase;

use function mkdir;
use function sys_get_temp_dir;
use function uniqid;

final class FileStateStoreTest extends TestCase
{
    public function testRoundTripAndDelete(): void
    {
        $path  = $this->tempPath('pending-start.json');
        $store = new FileStateStore($path);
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
