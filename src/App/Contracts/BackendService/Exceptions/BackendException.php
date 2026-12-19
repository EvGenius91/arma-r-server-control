<?php

declare(strict_types=1);

namespace App\Contracts\BackendService\Exceptions;

use RuntimeException;

/**
 * Бекенд не ответил, вернул JSON-RPC error, HTTP вне 2xx или status, отличный от Ok.
 */
final class BackendException extends RuntimeException
{
}
