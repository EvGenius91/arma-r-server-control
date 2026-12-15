<?php

declare(strict_types=1);

namespace App\ServerControl\State;

use RuntimeException;

use function array_key_exists;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function is_array;
use function is_dir;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function mkdir;
use function unlink;

use const JSON_THROW_ON_ERROR;

final class FileStateStore implements StateStoreInterface
{
    public function __construct(private readonly string $path)
    {
    }

    public function load(): ?PendingStart
    {
        if (! is_file($this->path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($this->path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded) || ! is_string($decoded['uid'] ?? null)) {
            throw new RuntimeException('Invalid pending start');
        }

        $phase = Phase::tryFrom((string) ($decoded['phase'] ?? ''));
        if ($phase === null) {
            throw new RuntimeException('Unknown phase');
        }

        return new PendingStart(
            $decoded['uid'],
            $phase,
            $this->nullableString($decoded, 'reportStatus'),
            $this->nullableString($decoded, 'failReason'),
        );
    }

    public function save(PendingStart $state): void
    {
        $this->ensureDirectory();
        file_put_contents($this->path, json_encode([
            'uid'          => $state->uid,
            'phase'        => $state->phase->value,
            'reportStatus' => $state->reportStatus,
            'failReason'   => $state->failReason,
        ], JSON_THROW_ON_ERROR));
    }

    public function delete(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }

    /** @param array<string, mixed> $decoded */
    private function nullableString(array $decoded, string $key): ?string
    {
        if (! array_key_exists($key, $decoded) || $decoded[$key] === null) {
            return null;
        }

        if (! is_string($decoded[$key])) {
            throw new RuntimeException('Invalid pending start');
        }

        return $decoded[$key];
    }

    private function ensureDirectory(): void
    {
        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }
}
