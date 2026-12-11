<?php

declare(strict_types=1);

namespace Rapira\Kv;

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
 * Every call goes to the backend and suspends the fiber it was made from until the backend answers;
 * outside a fiber it blocks the process. A call the backend does not answer within the storage's
 * configured timeout throws {@see StorageException}. An empty key, a key or value past the driver's
 * limits, or a TTL below 1 throws `\ValueError` before anything is sent.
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
     * @param non-empty-string $key
     *
     * @return string|null Null when the key is absent or expired; an empty string is a stored value.
     *
     * @throws StorageException
     */
    public function get(string $key): ?string;

    /**
     * Read several keys in one round trip.
     *
     * @param list<non-empty-string> $keys
     *
     * @return array<array-key, string> Present keys only, in the order requested.
     *
     * @throws StorageException
     */
    public function getMany(array $keys): array;

    /**
     * @param non-empty-string $key
     *
     * @throws StorageException
     */
    public function has(string $key): bool;

    /**
     * Store $value under $key, replacing whatever was there along with its TTL.
     *
     * @param non-empty-string $key
     * @param int<1, max>|null $ttl Microseconds until the key expires; null never expires it. A driver
     *        with a coarser resolution rounds up.
     *
     * @throws StorageException
     */
    public function set(string $key, string $value, ?int $ttl = null): void;

    /**
     * Store several values in one round trip, all with the same $ttl.
     *
     * Not atomic: when it throws, any subset of $values may have been stored.
     *
     * @param array<array-key, string> $values Keyed by storage key.
     * @param int<1, max>|null $ttl As in {@see self::set()}.
     *
     * @throws StorageException
     */
    public function setMany(array $values, ?int $ttl = null): void;

    /**
     * Removing an absent key is not an error.
     *
     * @param non-empty-string $key
     *
     * @throws StorageException
     */
    public function delete(string $key): void;

    /**
     * Remove several keys in one round trip. Not atomic, as {@see self::setMany()}.
     *
     * @param list<non-empty-string> $keys
     *
     * @throws StorageException
     */
    public function deleteMany(array $keys): void;

    /**
     * Replace the TTL of $key, leaving its value as it is.
     *
     * @param non-empty-string $key
     * @param int<1, max>|null $ttl As in {@see self::set()}.
     *
     * @return bool False when the key is absent or already expired; nothing is stored then.
     *
     * @throws StorageException
     */
    public function setTtl(string $key, ?int $ttl): bool;

    /**
     * Remove every key in this storage's scope.
     *
     * @throws StorageException
     */
    public function clear(): void;
}
