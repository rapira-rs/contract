<?php

declare(strict_types=1);

namespace Rapira\Kv;

use Rapira\Future;
use Rapira\Kv\Exception\StorageException;

/**
 * One configured key-value storage, whatever its driver. Obtain it from {@see KvClient::getStorage()}.
 *
 * Keys and values are bytes; what a value encodes is the caller's business. The scope — a database
 * number, a key prefix — is configuration: every key here is relative to it, and {@see self::clear()}
 * never reaches past it.
 *
 * A TTL bounds a key's life from above: a driver that evicts under memory pressure may drop a key
 * before it expires, so a stored key can read back as absent at any time.
 *
 * Every verb but {@see self::name()} and {@see self::withTimeout()} sends its request to the backend
 * and returns a {@see Future} without waiting. Its `await()` throws {@see StorageException} when the
 * backend fails or the operation outlives the storage's timeout. An empty key, a key or value past the
 * driver's limits, or a TTL below 1 throws `\ValueError` from the call itself, and nothing is sent.
 *
 * A write that fails with {@see StorageException} — set, delete, a TTL change, a clear — leaves its
 * outcome unknown: the backend may have applied it, in full or in part, before the failure reached
 * PHP. A timeout or a connection lost after the request went out is such a failure.
 *
 * Results keyed by storage key are PHP arrays, so a key spelled as a canonical decimal integer comes
 * back as an `int` array key; `(string)` restores it exactly.
 */
interface KvStorage
{
    /**
     * The storage's name in `rapira.toml`.
     *
     * @return non-empty-string
     */
    public function name(): string;

    /**
     * The same storage with every operation bounded by $timeout instead of the timeout `rapira.toml`
     * configures. This instance stays as it is.
     *
     * The timeout runs from the verb's call, not from `await()`, and covers the whole operation:
     * waiting for a connection, reconnecting, the backend's answer. An operation that outlives it fails
     * with {@see StorageException}; a write among them may still have been applied, as the interface
     * description says.
     *
     * Not the timeout of {@see Future::await()}: that one bounds a single wait, while the operation goes
     * on and can be awaited again.
     *
     * @param int<1, max>|null $timeout Microseconds; null restores the configured timeout. A driver with
     *        a coarser resolution rounds up.
     *
     * @throws \ValueError $timeout is below 1.
     */
    public function withTimeout(?int $timeout): static;

    /**
     * @param non-empty-string $key
     *
     * @return Future<string|null> Null when the key is absent or expired; an empty string is a stored
     *         value.
     */
    public function get(string $key): Future;

    /**
     * Read several keys in one round trip.
     *
     * @param list<non-empty-string> $keys
     *
     * @return Future<array<array-key, string>> Present keys only, in the order requested.
     */
    public function getMany(array $keys): Future;

    /**
     * @param non-empty-string $key
     *
     * @return Future<bool>
     */
    public function has(string $key): Future;

    /**
     * Store $value under $key, replacing whatever was there along with its TTL.
     *
     * @param non-empty-string $key
     * @param int<1, max>|null $ttl Microseconds until the key expires; null never expires it. A driver
     *        with a coarser resolution rounds up.
     *
     * @return Future<null>
     */
    public function set(string $key, string $value, ?int $ttl = null): Future;

    /**
     * Store several values in one round trip, all with the same $ttl.
     *
     * Not atomic: when it fails, any subset of $values may have been stored.
     *
     * @param array<array-key, string> $values Keyed by storage key.
     * @param int<1, max>|null $ttl As in {@see self::set()}.
     *
     * @return Future<null>
     */
    public function setMany(array $values, ?int $ttl = null): Future;

    /**
     * Removing an absent key is not an error.
     *
     * @param non-empty-string $key
     *
     * @return Future<null>
     */
    public function delete(string $key): Future;

    /**
     * Remove several keys in one round trip. Not atomic, as {@see self::setMany()}.
     *
     * @param list<non-empty-string> $keys
     *
     * @return Future<null>
     */
    public function deleteMany(array $keys): Future;

    /**
     * Replace the TTL of $key, leaving its value as it is.
     *
     * @param non-empty-string $key
     * @param int<1, max>|null $ttl As in {@see self::set()}.
     *
     * @return Future<bool> False when the key is absent or already expired; nothing is stored then.
     */
    public function setTtl(string $key, ?int $ttl): Future;

    /**
     * Remove every key in this storage's scope.
     *
     * @return Future<null>
     */
    public function clear(): Future;
}
