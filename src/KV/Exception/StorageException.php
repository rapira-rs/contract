<?php

declare(strict_types=1);

namespace Rapira\KV\Exception;

use Rapira\Exception\RapiraThrowable;

/**
 * The backend did not carry out a call: unreachable, refused it, or did not answer within the
 * storage's configured timeout.
 *
 * Not {@see \Rapira\Exception\TimeoutException}: that one means a wait found nothing and is routine,
 * while a backend that does not answer is a failure like any other here. A cache-aside caller catches
 * this and falls through to the source.
 */
class StorageException extends \RuntimeException implements RapiraThrowable {}
