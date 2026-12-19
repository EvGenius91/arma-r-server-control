<?php

declare(strict_types=1);

namespace App\Contracts\LockService\Exceptions;

use RuntimeException;

/**
 * Каталог или файл lock создать нельзя.
 */
final class LockServiceException extends RuntimeException
{
}
