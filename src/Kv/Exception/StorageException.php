<?php

declare(strict_types=1);

namespace Rapira\Kv\Exception;

use Rapira\Exception\RapiraThrowable;

/**
 * The backend did not carry out an operation: unreachable, refused it, or did not answer within the
 * storage's configured timeout. Thrown from the operation's {@see \Rapira\Future::await()}.
 *
 * Not {@see \Rapira\Exception\TimeoutException}: that one means `await()` gave up its own wait while
 * the operation goes on, while a backend that does not answer is a failure like any other here. A cache-aside caller catches
 * this and falls through to the source.
 */
class StorageException extends \RuntimeException implements RapiraThrowable {}
