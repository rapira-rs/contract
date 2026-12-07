# Rapira contract — OpenTelemetry

The shared rules live in the [package README](../../README.md); this file holds only what is
OpenTelemetry's own.

PHP records spans with the OpenTelemetry PHP SDK as usual; the host exports them. The PHP side hands
each finished, sampled span to `export_span()`, and from there the host's own SDK takes it: batching,
the exporter and its Resource are configured once, in `rapira.toml`, for PHP's spans and the host's
alike.

```php
namespace Rapira\OpenTelemetry;

/** Never waits, never throws. The host batches and exports under its own Resource. */
function export_span(Trace\Span $span): void {}

final readonly class Scope
{
    public function __construct(
        public string $name,
        public ?string $version = null,
        public ?string $schemaUrl = null,
        public array $attributes = [],
    ) {}
}

namespace Rapira\OpenTelemetry\Trace;

final readonly class Span
{
    public function __construct(
        public string $traceId,          // 32 lowercase hex digits, not all zero
        public string $spanId,           // 16 lowercase hex digits, not all zero
        public ?string $parentSpanId,    // null for a root span
        public string $name,
        public SpanKind $kind,
        public int $startTime,           // nanoseconds since the Unix epoch
        public int $endTime,
        public \Rapira\OpenTelemetry\Scope $scope,
        public Status $status = new Status(),
        public array $attributes = [],
        public array $events = [],       // list<Event>
        public array $links = [],        // list<Link>
        public bool $parentIsRemote = false,
        public string $traceState = '',
        public int $droppedAttributesCount = 0,
        public int $droppedEventsCount = 0,
        public int $droppedLinksCount = 0,
    ) {}
}

final readonly class Event { /* name, time, attributes, droppedAttributesCount */ }
final readonly class Link { /* traceId, spanId, traceFlags, isRemote, traceState, attributes, droppedAttributesCount */ }
final readonly class Status { /* StatusCode $code = Unset, string $description = '' */ }

enum SpanKind { case Internal; case Server; case Client; case Producer; case Consumer; }
enum StatusCode { case Unset; case Ok; case Error; }
```

## Shape

The host builds its tracing on the official Rust SDK, whose processors take one finished span at a
time. So the boundary carries one span per call, as objects the extension reads directly — the same
unit the host's processor takes, with no encoding on either side. Batching is the host's: it gathers
spans from every worker, and a PHP-side batch would only delay them and lose them with a killed worker
— the PHP SDK runs with the simple processor, `OTEL_PHP_TRACES_PROCESSOR=simple`.

The types follow the OpenTelemetry data model, which is why the namespace names it. `Trace\` holds
what belongs to spans; `Scope` is shared by every signal and sits above it, so other signals arrive as
siblings of `Trace\` with an `export_*` function each. `Scope` has no dropped-attributes count: the
host's SDK has nowhere to keep one.

Attributes are typed loosely on purpose. Spans reach the SDK past any bridge — through the
OpenTelemetry API directly, through extension hooks — and the SDK lets through int keys, maps and mixed
lists. The host has to validate anyway to build its own values, so it normalizes, by the rules on
`export_span()`, and a span looks the same whichever way it came.

## Sampling

The decision is taken once, when a trace starts, and travels with it: in the `traceparent` the PHP
side sends on, to services that keep or drop their part of the trace by it. A host that sampled
exported spans again would drop PHP's part of traces whose other parts survive, so it does not.

For a request, the host takes the decision, by the policy in `rapira.toml`, and the request carries it:

- For every request the HTTP and gRPC plugins hand to PHP, in every mode, the host opens a server span
  of its own and exports it with PHP's spans.
- The request PHP sees has the host's `traceparent` — an HTTP header, or a gRPC metadata entry under
  the same name: the trace id, the host span as the parent, and the host's decision in the sampled
  flag. It replaces the client's.
- A `traceparent` the client sent is the parent of the host span, and its sampled flag is an input to
  the host's policy, not the decision. Without one, the host starts the trace. The client's
  `tracestate` and `baggage` are passed on unchanged.
- With tracing off in `rapira.toml`, the host opens no span and leaves the headers as the client sent
  them.

The decision rides on the request rather than being asked for, so every unit in flight carries its own,
whichever fiber handles it. The PHP SDK follows it with a parent-based sampler, `OTEL_TRACES_SAMPLER`:

- `parentbased_always_on` (the SDK's default), `parentbased_always_off`, or `parentbased_traceidratio`
  fit: each follows the host's decision on a request, and its root sampler applies only to traces
  PHP starts without a parent, such as a console command or a queue consumer without context;
- `traceidratio` does not: it samples a second time over the host's decision;
- `always_on` does not: it exports PHP's spans of a trace the host dropped, under a parent that is
  never exported;
- `always_off` does not: it drops what the host kept.

## Not in the contract

| Omitted | Why |
|---|---|
| OTLP bytes (`ExportTraceServiceRequest`) as the payload | the host's SDK takes span structures, not OTLP: bytes would be encoded in PHP only to be decoded and converted back, and would make a protobuf runtime a dependency of every bridge |
| Resource on the span or beside it | the host's, from `rapira.toml`: the worker is part of the host process, and one service is one Resource. `OTEL_SERVICE_NAME` and `OTEL_RESOURCE_ATTRIBUTES` on the PHP side have no effect |
| trace flags on the span | only sampled spans are handed over, so the sampled bit is always set. A link keeps its flags: the context it points to may be unsampled |
| sampling in `export_span()` | the decision has already travelled downstream with the trace, see [Sampling](#sampling) |
| a `should_sample()` function | a process-wide call cannot tell which of the units in flight asks, and the request already carries the decision |
| a sampling flag of Rapira's own on the request | `traceparent` already has one, and every OpenTelemetry SDK reads it without a Rapira-specific sampler |
| a return value or an exception | a dropped span is the host's metric, never the caller's branch |
