<?php

declare(strict_types=1);

namespace App\Services\StateService;

use App\Contracts\StateService\Dto\PendingStart;
use App\Contracts\StateService\Enums\Phase;
use App\Contracts\StateService\Exceptions\StateServiceException;
use App\Contracts\StateService\StateServiceInterface;
use JsonException;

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

/**
 * JSON `uid`, `phase`, `reportStatus`, `failReason` в одном файле.
 */
final readonly class StateService implements StateServiceInterface
{
    /** @param string $path Путь к `data/pending-start.json`. */
    public function __construct(private string $path)
    {
    }

    /**
     * {@inheritdoc}
     */
    public function load(): ?PendingStart
    {
        if (! is_file($this->path)) {
            return null;
        }

        try {
            $decoded = json_decode((string) file_get_contents($this->path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new StateServiceException('Invalid pending start', 0, $exception);
        }

        if (! is_array($decoded) || ! is_string($decoded['uid'] ?? null)) {
            throw new StateServiceException('Invalid pending start');
        }

        $phase = Phase::tryFrom((string) ($decoded['phase'] ?? ''));
        if ($phase === null) {
            throw new StateServiceException('Unknown phase');
        }

        return new PendingStart(
            $decoded['uid'],
            $phase,
            $this->nullableString($decoded, 'reportStatus'),
            $this->nullableString($decoded, 'failReason'),
        );
    }

    /**
     * {@inheritdoc}
     */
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

    /**
     * {@inheritdoc}
     */
    public function delete(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }

    /**
     * @param array<string, mixed> $decoded Уже разобранный JSON файла состояния.
     * @throws StateServiceException Поле есть, но это не строка и не null.
     */
    private function nullableString(array $decoded, string $key): ?string
    {
        if (! array_key_exists($key, $decoded) || $decoded[$key] === null) {
            return null;
        }

        if (! is_string($decoded[$key])) {
            throw new StateServiceException('Invalid pending start');
        }

        return $decoded[$key];
    }

    /** Создаёт каталог файла состояния, если его ещё нет. */
    private function ensureDirectory(): void
    {
        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }
}
