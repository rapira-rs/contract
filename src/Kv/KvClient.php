<?php

declare(strict_types=1);

namespace Rapira\Kv;

use Rapira\Client;
use Rapira\Kv\Exception\NoStorageError;

/**
 * The KV plugin's handle: the storages configured under the `kv` section of `rapira.toml`. Obtain it
 * from {@see \Rapira\get_client()}.
 *
 * ```php
 * $cache = \Rapira\get_client(KvClient::class)->getStorage('cache');
 *
 * $cache->set('user:42', $payload, 300_000_000);
 * ```
 */
interface KvClient extends Client
{
    /**
     * The storage configured under $name. Same instance for the life of the process.
     *
     * Its driver-specific interface, where there is one, is reached with `instanceof`.
     *
     * @throws NoStorageError Nothing is configured under $name.
     */
    public function getStorage(string $name): Storage;

    /**
     * @return list<non-empty-string> Every configured storage, in configuration order.
     */
    public function getStorageNames(): array;
}
