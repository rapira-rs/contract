<?php

declare(strict_types=1);

namespace Rapira\KV;

use Rapira\Client;
use Rapira\KV\Exception\NoStorageError;

/**
 * The KV plugin's handle: the storages configured under the `kv` section of `rapira.toml`. Obtain it
 * from {@see \Rapira\get_client()}.
 *
 * ```php
 * $cache = \Rapira\get_client(KVClient::class)->storage('cache');
 *
 * $cache->set('user:42', $payload, 300_000_000);
 * ```
 */
interface KVClient extends Client
{
    /**
     * The storage configured under $name. Same instance for the life of the process.
     *
     * Its driver-specific interface, where there is one, is reached with `instanceof`.
     *
     * @throws NoStorageError Nothing is configured under $name.
     */
    public function storage(string $name): Storage;

    /**
     * @return list<non-empty-string> Every configured storage, in configuration order.
     */
    public function storageNames(): array;
}
