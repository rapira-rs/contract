<?php

declare(strict_types=1);

namespace Rapira\Exception;

/**
 * A client plugin's `get_client()`, such as {@see \Rapira\Kv\get_client()}, was called while the host
 * does not run that plugin.
 *
 * The plugin is not built into the host, or its section is missing from `rapira.toml`. A configuration
 * error the script cannot recover from, so nobody catches it and the script fatals.
 */
class NoClientError extends \Error implements RapiraThrowable {}
