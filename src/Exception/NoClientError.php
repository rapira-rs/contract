<?php

declare(strict_types=1);

namespace Rapira\Exception;

/**
 * {@see \Rapira\get_client()} was asked for an interface no loaded plugin implements.
 *
 * The plugin is not built into the host, its section is missing from `rapira.toml`, or the interface
 * is a resource's rather than a plugin's — `Kv\Storage` instead of `Kv\KvClient`. A configuration
 * error the script cannot recover from, so nobody catches it and the script fatals.
 */
class NoClientError extends \Error implements RapiraThrowable {}
