# Rapira contract — Kv

The shared core — `NoClientError`, the rules every plugin obeys — lives in the
[package README](../../README.md); this file holds only what is the KV plugin's own.

Host-side one plugin owns every key-value storage configured under `kv` in `rapira.toml`, each with its
driver, connection, scope and timeout. The worker sees the plugin's handle and, through it, storages by
name: one interface whatever the driver.

```php
namespace Rapira\Kv;

use Rapira\Future;

/** In every mode. Throws \Rapira\Exception\NoClientError when the host does not run the plugin. */
function get_client(): KvClient {}

interface KvClient
{
    /** Throws Exception\NoStorageError for a name `rapira.toml` does not configure. */
    public function getStorage(string $name): KvStorage;

    /** @return list<non-empty-string> */
    public function getStorageNames(): array;
}

/**
 * Every verb but name() and withTimeout() returns a Future without waiting; its await() throws
 * Exception\StorageException. A write that throws it may still have been applied.
 */
interface KvStorage
{
    public function name(): string;

    /** A copy bounded by $timeout µs from each call; null: the configured one. This one stays as it is. */
    public function withTimeout(?int $timeout): static;

    /** @return Future<string|null> null: absent or expired. '' is a value. */
    public function get(string $key): Future;

    /** @return Future<array<array-key, string>> present keys only */
    public function getMany(array $keys): Future;

    /** @return Future<bool> */
    public function has(string $key): Future;

    /** $ttl in microseconds; null never expires. @return Future<null> */
    public function set(string $key, string $value, ?int $ttl = null): Future;

    /** Not atomic. @return Future<null> */
    public function setMany(array $values, ?int $ttl = null): Future;

    /** @return Future<null> */
    public function delete(string $key): Future;

    /** @return Future<null> */
    public function deleteMany(array $keys): Future;

    /** The value stays. @return Future<bool> false: absent or expired. */
    public function setTtl(string $key, ?int $ttl): Future;

    /** Within the storage's configured scope only. @return Future<null> */
    public function clear(): Future;
}
```

```php
$kv = \Rapira\Kv\get_client();

$user = $kv->getStorage('cache')->get('user:42');        // sent, not awaited
$session = $kv->getStorage('sessions')->get($sessionId); // runs alongside

$payload = $user->await();

$fast = $kv->getStorage('cache')->withTimeout(20_000);    // 20 ms for this request's lookups
```

## Shape

- **Two steps to a storage.** `get_client()` hands out the plugin; which of its resources to use is
  plugin vocabulary, so the storage name goes to `KvClient::getStorage()`, not to the function.
- **Only the backend is asynchronous.** The `KvStorage` verbs return a `Future`, per the package rule.
  `getStorage()`, `getStorageNames()`, `name()` and `withTimeout()` answer without the backend, and a
  bad argument throws `\ValueError` from the call itself: nothing is sent, so nothing is there to await.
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
  them the same way, by falling through to the source. A storage timeout is not the shared
  `TimeoutException`: that one is `await($timeout)` giving up its own wait while the operation goes
  on, this is the operation's failure.
- **A failed write is not a write that did not happen.** The request may reach the backend and be
  applied before the timeout fires or the connection drops, so a write that throws
  `StorageException` may have taken effect, in full or in part. A caller that must know reads back.
- **The timeout is the caller's, the default is configuration.** One backend serves a request that
  needs an answer in milliseconds and a job that can wait seconds; `withTimeout()` gives each its
  bound without a second `[kv.*]` table and its connections. It replaces the configured timeout,
  shorter or longer, and runs from the verb's call, so it covers connecting and reconnecting too: a
  backend that is down costs the caller its own bound, not the configuration's. A new object keeps
  the storage itself immutable, and `static` keeps a driver's interface through the call.
- **Driver extensions are subinterfaces.** A field or a verb one driver alone has goes on an interface
  under the driver's namespace — `Kv\Redis\RedisStorage extends KvStorage` — and the storage object
  implements it. Code reaches it with `instanceof`; `getStorage()` keeps returning `KvStorage`. Behaviour
  several drivers share is an axis — an interface named for what it does, not for a driver.

## Not in the contract

| Omitted | Why |
|---|---|
| Serializers | the SDK can do it itself; the host never reads values |
| `$default` on `get()` | `?? $default` |
| `DateInterval`, absolute expiry | the SDK converts; absolute time needs agreeing clocks |
| A `Driver` enum on `KvStorage` | code that cares about the driver cares about its interface, which `instanceof` answers |
| `getTtl()` | see Shape; returns as an axis once a caller needs it |
| `getOrSet(callable)` | the host would call back into PHP mid-call; the SDK builds it — early expiration on `KvStorage` alone, single-flight on the atomic axis below |
| `Kv\get_storage($name)` | a second acquisition path; `get_client()` hands out the plugin, the plugin finds its resources |

## Open

1. **Atomic operations.** Set-if-absent, increment, compare-and-swap — the SDK cannot build any of them
   without a race. A candidate axis: `AtomicStorage extends KvStorage`, implemented by drivers that can.
   Set-if-absent and compare-and-delete are enough for a lock-based `getOrSet` in the SDK.
