<?php

declare(strict_types=1);

namespace App\Contracts\StateService\Exceptions;

use RuntimeException;

/**
 * Файл состояния есть, но его нельзя прочитать как фазу старта.
 */
final class StateServiceException extends RuntimeException
{
}
