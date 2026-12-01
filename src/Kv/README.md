# Rapira contract — Kv

The shared core — `Client`, `get_client()`, the rules every plugin obeys — lives in the
[package README](../../README.md); this file holds only what is the KV plugin's own.

Host-side one plugin owns every key-value storage configured under `kv` in `rapira.toml`, each with its
driver, connection, scope and timeout. The worker sees the plugin's handle and, through it, storages by
name: one interface whatever the driver.

```php
namespace Rapira\Kv;

interface KvClient extends \Rapira\Client
{
    /** Throws Exception\NoStorageError for a name `rapira.toml` does not configure. */
    public function getStorage(string $name): Storage;

    /** @return list<non-empty-string> */
    public function getStorageNames(): array;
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

    /** The value stays. False: absent or expired. */
    public function setTtl(string $key, ?int $ttl): bool;

    /** Within the storage's configured scope only. */
    public function clear(): void;
}
```

```php
$cache = \Rapira\get_client(KvClient::class)->getStorage('cache');
```

## Shape

- **Two steps to a storage.** `get_client()` finds a plugin by its interface; which of its resources to
  use is plugin vocabulary, so the storage name goes to `KvClient::getStorage()`, not to the facade.
  `KvClient` is what the facade hands out, `Storage` is what the handle hands out — asking the facade
  for `Storage` is a `NoClientError`.
- **Bytes in, bytes out.** Values are `string`. Serialization, encryption and compression are the SDK's:
  it can do all of them itself, and the host never needs to read a value.
- **Not PSR-16.** PSR-16 wants `mixed` values, a `$default`, `DateInterval` TTLs and its own exception
  interface — an adapter's job. The contract gives that adapter everything it cannot build itself:
  batches in one round trip and `clear()`.
- **TTL is written, never read.** `setTtl()` extends a key's life without rewriting its value — a
  sliding session — which `get()` plus `set()` cannot do without a race; its false says the session is
  already gone. Not `touch`: Redis's `TOUCH` leaves the TTL alone. Reading a TTL back would break
  interchangeability: the backend's TTL is not the expiry a layer above it keeps — early expiration
  stores its own inside the value — so the same entry would read differently depending on who wrote
  it. It would also need three answers — absent, never expires, time left — where one `?int` holds two.
- **Durations in microseconds**, as `receive()` counts them; relative, because an absolute expiry
  would need the PHP clock and the backend's to agree. A driver with a coarser resolution rounds up,
  so rounding never shortens a TTL. A TTL is an upper bound, not a promise: a driver that evicts under
  memory pressure — memcached, Redis with an eviction policy — may drop a key sooner.
- **Failures are one exception.** Unreachable, refused, timed out — a cache-aside caller answers all of
  them the same way, by falling through to the source. A timeout is not the shared
  `TimeoutException`: that one is a routine "nothing arrived", this is a failure.
- **Driver extensions are subinterfaces.** A field or a verb one driver alone has goes on an interface
  under the driver's namespace — `Kv\Redis\RedisStorage extends Storage` — and the storage object
  implements it. Code reaches it with `instanceof`; `getStorage()` keeps returning `Storage`. Behaviour
  several drivers share is an axis — an interface named for what it does, not for a driver.

## Not in the contract

| Omitted | Why |
|---|---|
| Serializers | the SDK can do it itself; the host never reads values |
| `$default` on `get()` | `?? $default` |
| `DateInterval`, absolute expiry | the SDK converts; absolute time needs agreeing clocks |
| A `Driver` enum on `Storage` | code that cares about the driver cares about its interface, which `instanceof` answers |
| `getTtl()` | see Shape; returns as an axis once a caller needs it |
| `getOrSet(callable)` | the host would call back into PHP mid-call; the SDK builds it — early expiration on `Storage` alone, single-flight on the atomic axis below |
| `get_storage($name)` as a global function | a second acquisition path; the facade finds plugins, the plugin finds its resources |

## Open

1. **Atomic operations.** Set-if-absent, increment, compare-and-swap — the SDK cannot build any of them
   without a race. A candidate axis: `AtomicStorage extends Storage`, implemented by drivers that can.
   Set-if-absent and compare-and-delete are enough for a lock-based `getOrSet` in the SDK.
