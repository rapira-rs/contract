<?php

declare(strict_types=1);

namespace Rapira\Kv\Exception;

use Rapira\Exception\RapiraThrowable;

/**
 * {@see \Rapira\Kv\KvClient::getStorage()} was asked for a name `rapira.toml` does not configure.
 *
 * The script and its configuration disagree, which no retry fixes: nobody catches it and the script
 * fatals. {@see \Rapira\Kv\KvClient::getStorageNames()} lists what is configured.
 */
class NoStorageError extends \Error implements RapiraThrowable {}
