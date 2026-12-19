<?php

declare(strict_types=1);

namespace App\Contracts\ProcessService\Exceptions;

use RuntimeException;

/**
 * `tasklist` не запустился или завершился с ненулевым кодом.
 */
final class ProcessQueryException extends RuntimeException
{
}
