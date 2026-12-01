# Rapira contract — KV

The shared core — `Client`, `get_client()`, the rules every plugin obeys — lives in the
[package README](../../README.md); this file holds only what is the KV plugin's own.

Host-side one plugin owns every key-value storage configured under `kv` in `rapira.toml`, each with its
driver, connection, scope and timeout. The worker sees the plugin's handle and, through it, storages by
name: one interface whatever the driver.

```php
namespace Rapira\KV;

interface KVClient extends \Rapira\Client
{
    /** Throws Exception\NoStorageError for a name `rapira.toml` does not configure. */
    public function storage(string $name): Storage;

    /** @return list<non-empty-string> */
    public function storageNames(): array;
}

/** Every call suspends the calling fiber until the backend answers. Throws Exception\StorageException. */
interface Storage
{
    public function name(): string;

    /** Null: absent or expired. '' is a value. */
    public function get(string $key): ?string;

    /** @return array<array-key, string> present keys only */
    public function getMany(array $keys): array;

    public function has(string $key): bool;

    /** $ttl in microseconds; null never expires. */
    public function set(string $key, string $value, ?int $ttl = null): void;

    /** Not atomic. */
    public function setMany(array $values, ?int $ttl = null): void;

    public function delete(string $key): void;

    public function deleteMany(array $keys): void;

    /** @return array<array-key, ?int> present keys only; null never expires */
    public function getTtl(array $keys): array;

    /** Within the storage's configured scope only. */
    public function clear(): void;
}
```

```php
$cache = \Rapira\get_client(KVClient::class)->storage('cache');
```

## Shape

- **Two steps to a storage.** `get_client()` finds a plugin by its interface; which of its resources to
  use is plugin vocabulary, so the storage name goes to `KVClient::storage()`, not to the facade.
  `KVClient` is what the facade hands out, `Storage` is what the handle hands out — asking the facade
  for `Storage` is a `NoClientError`.
- **Bytes in, bytes out.** Values are `string`. Serialization, encryption and compression are the SDK's:
  it can do all of them itself, and the host never needs to read a value.
- **Not PSR-16.** PSR-16 wants `mixed` values, a `$default`, `DateInterval` TTLs and its own exception
  interface — an adapter's job. The contract gives that adapter everything it cannot build itself:
  batches in one round trip and `clear()`.
- **One spelling per fact.** `get()` returns null only for absence. `getTtl()` leaves an absent key out
  of its result and returns null only for a key that never expires — one answer per state, three
  states. That is why it takes a list: a single-key form would need a second null.
- **Durations in microseconds**, as `receive()` counts them; relative, because an absolute expiry
  would need the PHP clock and the backend's to agree. A driver with a coarser resolution rounds up,
  so a key never expires earlier than asked.
- **Failures are one exception.** Unreachable, refused, timed out — a cache-aside caller answers all of
  them the same way, by falling through to the source. A timeout is not the shared
  `TimeoutException`: that one is a routine "nothing arrived", this is a failure.
- **Driver extensions are subinterfaces.** A field or a verb one driver alone has goes on an interface
  under the driver's namespace — `KV\Redis\RedisStorage extends Storage` — and the storage object
  implements it. Code reaches it with `instanceof`; `storage()` keeps returning `Storage`. Behaviour
  several drivers share is an axis — an interface named for what it does, not for a driver.

## Not in the contract

| Omitted | Why |
|---|---|
| Serializers | the SDK can do it itself; the host never reads values |
| `$default` on `get()` | `?? $default` |
| `DateInterval`, absolute expiry | the SDK converts; absolute time needs agreeing clocks |
| A `Driver` enum on `Storage` | code that cares about the driver cares about its interface, which `instanceof` answers |
| `get_storage($name)` as a global function | a second acquisition path; the facade finds plugins, the plugin finds its resources |

## Open

1. **Atomic operations.** Set-if-absent, increment, compare-and-swap — the SDK cannot build any of them
   without a race. A candidate axis: `AtomicStorage extends Storage`, implemented by drivers that can.
