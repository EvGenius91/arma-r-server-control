<?php

declare(strict_types=1);

namespace AppTest;

use PHPUnit\Framework\TestCase;

use function chdir;
use function dirname;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function json_decode;
use function mkdir;
use function unlink;

use const JSON_THROW_ON_ERROR;

final class RuntimeDependenciesTest extends TestCase
{
    public function testLaminasCliIsARuntimeDependency(): void
    {
        $composer = json_decode(
            (string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($composer);
        self::assertArrayHasKey('laminas/laminas-cli', $composer['require']);
    }

    public function testStaleConfigCacheDoesNotHideLocalSettings(): void
    {
        $root  = dirname(__DIR__, 2);
        $local = $root . '/config/autoload/server-control.local.php';
        $cache = $root . '/data/cache/config-cache.php';
        chdir($root);

        $localBackup = file_exists($local) ? file_get_contents($local) : null;
        $cacheBackup = file_exists($cache) ? file_get_contents($cache) : null;
        if (! is_dir($root . '/data/cache')) {
            mkdir($root . '/data/cache', 0775, true);
        }

        file_put_contents(
            $local,
            "<?php\ndeclare(strict_types=1);\n"
            . "return ['server-control' => ['backend_base_url' => 'http://cache-test.example']];\n",
        );
        file_put_contents(
            $cache,
            "<?php\nreturn ['server-control' => ['backend_base_url' => ''],"
            . " 'config_cache_path' => 'data/cache/config-cache.php'];\n",
        );

        try {
            $config = require $root . '/config/config.php';
            self::assertSame('http://cache-test.example', $config['server-control']['backend_base_url']);
        } finally {
            if ($localBackup === null) {
                unlink($local);
            } else {
                file_put_contents($local, $localBackup);
            }
            if ($cacheBackup === null) {
                if (file_exists($cache)) {
                    unlink($cache);
                }
            } else {
                file_put_contents($cache, $cacheBackup);
            }
        }
    }
}
