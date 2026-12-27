<p align="center">
    <a href="https://rapira.rs"><picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/rapira-rs/.github/main/resources/logo-bg-dark.svg">
        <img alt="Rapira" src="https://raw.githubusercontent.com/rapira-rs/.github/main/resources/logo-bg-light.svg" style="width: 4in; display: block">
    </picture></a>
</p>

<p align="center">PHP-side contract for the Rapira application server</p>

<div align="center">

[![Documentation](https://img.shields.io/badge/Documentation-blue?style=for-the-badge&logo=gitbook&logoColor=white)](https://rapira.rs/docs/)
[![Sponsor](https://img.shields.io/static/v1?style=for-the-badge&label=&message=Sponsor&logo=githubsponsors&logoColor=white&color=%23EA4AAA)](https://rapira.rs/sponsor/)

[![Psalm Level](https://shepherd.dev/github/rapira-rs/contract/level.svg)](https://shepherd.dev/github/rapira-rs/contract)
[![Type Coverage](https://shepherd.dev/github/rapira-rs/contract/coverage.svg)](https://shepherd.dev/github/rapira-rs/contract)

</div>

<br />

PHP-side contract for [Rapira](https://rapira.rs/), a PHP application server written in Rust.
PHP is embedded in the server process — no FastCGI, no sockets, no serialization. This package declares the
types that boundary speaks; the extension provides the objects.

## Install

```bash
composer require rapira/contract
```

[![PHP](https://img.shields.io/packagist/php-v/rapira/contract.svg?style=flat-square&logo=php)](https://packagist.org/packages/rapira/contract)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/rapira/contract.svg?style=flat-square&logo=packagist)](https://packagist.org/packages/rapira/contract)
[![License](https://img.shields.io/packagist/l/rapira/contract.svg?style=flat-square)](LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/rapira/contract.svg?style=flat-square)](https://packagist.org/packages/rapira/contract/stats)

Requires PHP 8.4 — the extension's floor; the stubs themselves use nothing newer than 8.2.

## Contract

Execution modes form a ladder — `Rapira\Mode`, read back at runtime from `get_mode()`: `Classic` boots the
script per request, `Worker` boots it once and serves requests one after another through the SAPI
superglobals, `Dispatcher` takes requests as units of work through this contract — one at a time or
concurrently on fibers. Only `Dispatcher` mode has a dispatcher; everything below lives on that rung.

```php
namespace Rapira;

/** Throws Exception\NoDispatcherError outside Dispatcher mode. Same instance for the life of the process. */
function get_dispatcher(): Dispatcher {}

/** The mode the host launched this process in. Fixed for the life of the process. */
function get_mode(): Mode {}

/** Throws Exception\NotInWorkerModeError outside Worker mode. Serves the next SAPI request through $handler; false once the host will hand out no more requests to this app instance. */
function handle_request(callable $handler): bool {}

/** Version of the running Rapira server. */
function get_version(): string {}

/** The calling thread writes the record to the host log under the `app` target. Never throws. */
function log(string $message, LogLevel $level = LogLevel::Info, array $context = []): void {}

/** Live objects per class, uncollected cycles included. Nothing is referenced or flagged. Every mode. */
function count_objects(): array {}  // array<class-string, int<1, max>>, keyed by $object::class

/** Live objects matching any of $classes by instanceof, or all of them when empty; values are null. */
function get_objects(array $classes = []): \WeakMap {}

/** No backing values; a PSR-3 bridge squashes eight levels into these five. */
enum LogLevel { case Error; case Warning; case Info; case Debug; case Trace; }

enum Mode { case Classic; case Worker; case Dispatcher; }

interface Dispatcher
{
    /** Plugin identity: "grpc", "jobs", "http"... */
    public function name(): string;

    /**
     * Never blocks.
     *
     * @return Work|null Returns null if no unit is ready or the worker holds 128 unfinished units.
     * @throws Exception\ClosedException No more work will arrive for this app instance.
     */
    public function tryReceive(): ?Work;

    /**
     * Blocks the worker thread while waiting, even inside a fiber.
     *
     * @param int<-1, max> $timeout Time in microseconds. Use -1 to wait indefinitely or 0 to return immediately.
     * @throws Exception\TimeoutException No unit became available in time, or $timeout is zero at the 128-unit limit.
     * @throws Exception\ClosedException No more work will arrive for this app instance.
     * @throws \Error The worker holds 128 unfinished units and $timeout is not zero.
     */
    public function receive(int $timeout = -1): Work;

    /** Live plugin counters. Observability only — never a control-flow source. */
    public function getInfo(): DispatcherInfo;
}

interface Work
{
    public function isFinalized(): bool;

    /** Is the result still wanted? False on deadline, disconnected client, lost lease. */
    public function isCancelled(): bool;
}

/** Immutable snapshot: all values captured at creation, so the counters are consistent. */
interface DispatcherInfo
{
    /** @return int<0, max> Units the plugin holds pending, not yet handed to any worker. */
    public function pendingCount(): int;

    /** @return int<0, max> Units handed to this worker and not yet finalized or released by this worker, including host-cancelled units until PHP finalizes or drops them. */
    public function activeCount(): int;
}

/**
 * An operation the host has started; what a client plugin's backend verbs return. Not ordered against
 * other operations until awaited. Runs to completion awaited or not; an unawaited failure is logged.
 *
 * @template-covariant T
 */
interface Future
{
    /** Never waits. True once a value or a failure has arrived. */
    public function isComplete(): bool;

    /**
     * Blocks the worker thread while waiting, even inside a fiber. Use isComplete() if other fibers on this worker must continue to run. Same value or same exception on every call once complete.
     *
     * @param int<-1, max> $timeout Microseconds to wait; -1 waits indefinitely, 0 not at all.
     * @return T
     * @throws Exception\TimeoutException Nothing arrived within $timeout; the operation goes on.
     */
    public function await(int $timeout = -1): mixed;
}

/** The two arms of an address: a port exists exactly when the endpoint is an IP one. Shared, since
 *  every plugin that names a peer names it the same way. */
final readonly class InetAddress
{
    public function __construct(
        public string $ip,
        public int $port,      // int<1, 65535> — the zero sentinel is gone with the union
    ) {}
}

final readonly class UnixAddress
{
    public function __construct(
        public ?string $path,  // null: an unnamed peer, the usual case for a connecting client
    ) {}
}
```

Dispatcher plugins narrow `receive()` natively and add their own finalization verbs; a client plugin
declares its own interface with the verbs PHP calls it with and hands it out from a `get_client()` of its
own. Each plugin's surface, and the reasoning behind its shape, lives beside its stubs:

- [`Rapira\Http`](src/Http/README.md) — the request/response exchange, framing, content coding.
- [`Rapira\Grpc`](src/Grpc/README.md) — the call and its responder, streams, statuses, metadata.
- [`Rapira\Kv`](src/Kv/README.md) — named key-value storages behind one interface.

Spans recorded with the OpenTelemetry PHP SDK are exported by the host, under its batching and
Resource, and a request arrives with the host's sampling decision in its `traceparent`: [`Rapira\OpenTelemetry`](src/OpenTelemetry/README.md).

## Rules

- PHP pulls, the host never pushes. The loop belongs to userland; without it there is no scheduler, no work
  between units, no event loop integration.
- Config flows TOML → host → PHP. PHP discovers what it serves and never parameterizes a plugin.
- One spelling per fact: `null` is "nothing at this moment", `ClosedException` is "no more work for this
  app instance", `TimeoutException` is "the wait elapsed". No value carries two meanings.
- Each dispatcher worker can hold up to 128 unfinished units. Finalize a unit to make room for the
  next one. At the limit, `tryReceive()` returns `null`, `receive(0)` throws `TimeoutException` and
  `receive()` with a nonzero timeout throws `\Error` immediately.
- A stop or app restart takes priority over the limit. Both methods throw `ClosedException` when
  the app instance can receive no more work.
- A blocking `receive()` waits on the worker thread, even inside a fiber. Use `tryReceive()` if other
  fibers on the worker must continue to run. The PHP application controls the scheduler.
- Plugins come in two directions. A dispatcher plugin feeds the process work, and only `Dispatcher` mode
  has one. A client plugin is called into, in every mode, and hands out its handle from a `get_client()`
  in its own namespace — `Kv\get_client(): KvClient`. The function takes no name: choosing among a
  plugin's configured resources, `KvClient::getStorage('cache')`, is the plugin's own vocabulary, and a
  plugin with no resources has nothing to choose.
- A call that reaches a backend returns a `Future` and does not wait: sending and collecting are two
  steps, so independent operations overlap without fibers. The host keeps no order between operations
  nobody has awaited — they may run on different connections — so code that reads its own write
  awaits the write first. An operation runs to completion whether its `Future` is awaited, collected
  or outlived by its unit of work; a failure nobody awaited goes to the host log.
- Finalization verbs live on the unit and are per-plugin. `Work` carries only the two facts a generic layer
  cannot compute for itself.
- Addresses are the union `InetAddress|UnixAddress`, mirroring Pingora's own `SocketAddr`: a unix
  listener has no IP and its connecting peer usually no name at all, so "a port exists" is a fact the
  type states — not a zero sentinel carrying two meanings. They live in `Rapira\`: HTTP and gRPC both
  put them on their request shapes, and what plugins share, the root holds.
- Each plugin owns a first-level namespace: `Rapira\Http`, `Rapira\Grpc`, later `Rapira\Jobs`; so does
  each standard the host speaks on PHP's behalf, named after it: `Rapira\OpenTelemetry`. `Rapira\`
  holds only what they share — `Dispatcher`, `Work`, `DispatcherInfo`, `Future`, `LogLevel`, the address types,
  `Tls`, the functions — and `Rapira\Exception\` only the exceptions more than one plugin can throw. A plugin's
  own live the same way, in its own `Exception\` sub-namespace — `Http\Exception\HeadAlreadyWrittenError` —
  one rule for where a throwable lives, whichever surface throws it. A refinement of a type is a
  sibling, not a child: `Grpc\StreamingRequest` extends `Grpc\Call` in the same namespace — a subtype
  is a way the parent comes, not something it hands out. A directory under a type's name holds only
  the shapes that type alone hands out — `Grpc\Call\Context` exists through `Call::getContext()` and
  nothing else — while what worker code constructs itself, `Status` and the boot-time descriptors,
  stays at the plugin root: the directory answers who gives you the object.
- Unfinalized units are the host's problem: it fails them and recycles the worker per pool policy.
- Cancellation is cooperative. VM interrupts are a pool watchdog, not routine cancellation, and cannot fire
  while PHP is inside a blocking native call.
- Interface members are methods, not hooked properties — internal classes cannot declare hooks, and the stub
  generator has no syntax for them.
- An accessor on an interface is `getX()` — `getInfo()`, `getRequest()`, `getMessage()`, `getStorage()`.
  A bare noun is kept for identity and configured scalars: `name()`, `serverName()`.
- Behaviour is an interface, data is a final readonly class with a public constructor. So every type is
  either mockable or constructible, and a test never needs the host: a fake `StreamingRequest` returns an
  array-backed `MessageStream`, a fixture `Context` carries a `new Metadata([...])`.
- The global functions cannot be redeclared per test, so without the extension each stub delegates to an
  `Internal\Runtime`, whose own answers are the fallbacks: `Classic`, no dispatcher, no worker requests,
  no client plugins, an `\Error` from the object functions — an empty answer there would read as "no leaks" —
  and exported spans dropped. A test double extends it and is put in place with
  `Internal\Double::setRuntime()`; scripted doubles and test tooling live in `rapira/testing`.
- The consumer is Rapira's SDK, not application code. Test for any addition: could the SDK compute it
  itself? Then it does not belong here — unless the fact lives in the type system: an SDK can wrap
  `next()` into an iterable value, but only `MessageStream` itself can pass an `iterable` parameter.
- Interfaces state behaviour, not the reasoning behind it. Why something is shaped the way it is, or absent,
  is recorded here.

## Object inspection

`count_objects()` and `get_objects()` exist for one job: finding what a long-running worker leaks. Userland
cannot walk the engine's object store, so the SDK cannot compute either. The hunt is a diff: count at
one request, count again a thousand later, see which class grows — then fetch that class's instances.
The count is the cheap step and touches no object; the fetch registers a weak reference per object it
returns, which is why it takes a class list instead of handing out the whole heap by default.

Neither function collects cycles first. Collection runs destructors, a side effect a read must not
have; calling `gc_collect_cycles()` before the snapshot is the SDK's choice to make.

## Exceptions

`Rapira\Exception\TimeoutException` and `Rapira\Exception\ClosedException` are both caught routinely — the
first by a loop doing periodic chores, the second as the loop's exit — so both need types. They extend the
SPL class that fits (`\RuntimeException`) and implement the `Rapira\Exception\RapiraThrowable` marker, so
"anything from Rapira" is catchable without forcing every error into one hierarchy. The marker is named
for what it spans: the `\Error` classes below implement it too, which makes it a supervisor's catch at
the top of the worker, never a handler's.

`AlreadyFinalizedError` extends `\Error` — nobody catches it, the script fatals, the host cleans up. Not
`\LogicException`, which frameworks catch broadly enough to swallow it. The error/exception split is left
to the native hierarchy, so `instanceof \Error` keeps meaning "your code is wrong" and no second marker is
needed for it. `NoDispatcherError` and `NotInWorkerModeError` are the same shape: a script asking for a
dispatcher or for the next request in a mode that does not provide it is wrong by construction.
`NoClientError` is the configuration counterpart: a script calling the `get_client()` of a plugin the
host does not run cannot recover by retrying.

`WorkDiscardedException` is finalizing a unit the host had already closed — expired deadline, drain, gone
client, lease lost to another worker. The worker broke no rule, so it is a runtime exception and not an
error, and a handler catches it to log the loss. Polling `Work::isCancelled()` at checkpoints avoids
getting there at all.

## Not in the contract

| Omitted | Why |
|---|---|
| `PluginHandlerConfig`, `create_plugin_handler($config)` | second source of truth for what `rapira.toml` owns |
| `PluginInterface` above `Dispatcher`, a `Client` above every client plugin's handle | a parent interface is extractable later at zero BC cost; a handle's plugin identity tells the caller nothing it did not know when it chose the function |
| `@template-covariant` generics | native return-type covariance already does this, engine-checked; `Future<T>` is the exception — no native type carries what `await()` returns |
| one `Rapira\get_client(class-string)` for every client plugin | its result is typed only through `@template`, and finding a plugin by interface needs one plugin per interface as a rule; a function per plugin is typed natively and needs no rule |
| a name on a plugin's `get_client()` | selecting a resource is plugin vocabulary; see Rules |
| `then()` and callbacks on `Future` | the host never pushes; continuations are the SDK's, built on `isComplete()` and `await()` |
| `cancel()` on `Future` | a sent write cannot be recalled, and "cancelled if not yet sent" adds a third outcome to every operation |
| `tryGet(): ?T` on `Future` | for a `Future<string\|null>` null would mean both "not yet" and "no value"; `isComplete()` then `await()` says it once |
| a synchronous twin of every backend verb | the consumer is the SDK, which wraps `->await()` once; two interfaces per plugin would double the contract |
| `Result` as the name | a Rust `Result` is ok-or-error, already settled; a `Future` is not yet |
| `isAlive()` | the exit condition needs one source; `while ($d->isAlive())` around a blocking call is wrong by construction |
| `concurrency(): int` | the host enforces a fixed 128-unit limit per worker, and `tryReceive()` returns `null` at capacity; the PHP loop enforces any lower limit itself |
| `inFlight()` as an exit condition | host counts unfinalized units, SDK counts live handlers — different numbers; as a `DispatcherInfo` counter it is fine |
| `LifecycleException` | several units in flight is the normal case, not a violation |
| `receiveMany()` | latency poison for request traffic; batching is plugin vocabulary |
| backing values on `LogLevel` | the host matches cases, so no string is on the wire — and without `tryFrom()` a PSR-3 bridge cannot half-map: `tryFrom($level) ?? Info` would file every `emergency` under `Info` |
| an exclusion list or name patterns on `get_objects()` | "everything but the noise" is still most of the heap, the costly fetch the class list exists to avoid; what lives in the process at all is `count_objects()`'s answer, filterable in userland. Patterns would add a matching language to the contract |
| refcounts as `get_objects()` values | stale once the snapshot returns, and iterating the map itself moves them |
| CN, SAN and issuer on `Tls`, or a field per certificate attribute | fingerprint pinning covers mTLS identity, and Pingora's `SslDigest` exposes nothing more ([pingora#421](https://github.com/cloudflare/pingora/issues/421)). When names are needed, the addition is one `certPem` field with the whole certificate — `openssl_x509_parse()` reads every attribute in userland |

## Open

1. **Client compatibility versions.** Which contract version a client was written against, matched to
   what the plugin implements — attributes on the client's interface are the direction. The interface
   running in the process is the plugin's own, not the stub's, so the requirement has to live on code
   built against the stubs.
2. **Retention paths.** `get_objects()` says what leaked, not what holds it. Answering that is a walk of
   the reference graph from the roots — a separate function with its own cost model.
3. **A class predicate on `get_objects()`.** `?callable(class-string): bool`, called once per distinct class,
   would cover any filter without a matching language, at the price of userland code running mid-scan.
   It fits as a second parameter beside `$classes` if a class list proves too narrow.
4. **Waiting on several `Future`s.** An SDK scheduler on fibers polls `isComplete()` between switches;
   when every fiber waits and nothing is complete, it either spins or sleeps a fixed interval. A host
   function that blocks until any of a set completes removes both, and only the host can provide it.

## References

- [rapira-rs/rapira#38](https://github.com/rapira-rs/rapira/issues/38) — plugin handler API; its
  config-object direction was superseded within its own thread.
- [rapira-rs/rapira#45](https://github.com/rapira-rs/rapira/issues/45) — dispatcher interfaces; origin of
  the pull model and the finalization discipline.
- [rapira-rs/rapira#72](https://github.com/rapira-rs/rapira/issues/72) — inspecting live objects to find
  memory leaks.
