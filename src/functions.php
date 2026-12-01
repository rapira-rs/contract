<?php

declare(strict_types=1);

namespace Rapira {

    use Rapira\Internal\Double;

    if (!\function_exists('Rapira\get_version')) {
        /**
         * Version of the running Rapira server.
         *
         * @return non-empty-string
         */
        function get_version(): string
        {
            return Double::runtime()->version();
        }

        /**
         * The mode Rapira is running this process in.
         *
         * Fixed for the life of the process: the host settles it at launch from `[pool] mode`, and nothing
         * moves a running process between modes. Unlike {@see get_dispatcher()} it answers in every mode —
         * reading the mode is how code tells whether asking for a dispatcher would even be valid, which it
         * is only in {@see Mode::Dispatcher}.
         */
        function get_mode(): Mode
        {
            return Double::runtime()->mode();
        }

        /**
         * Serve the next request in {@see Mode::Worker}.
         *
         * Blocks until the host has a request, exposes it through the SAPI superglobals and runs $handler for
         * it; the response is whatever the handler emitted through the SAPI — `header()`, `echo` — by the time
         * it returns. Returns false once the host will hand out no more requests to this app instance, so
         * the worker loop is `while (handle_request($handler));`. Requests are not units of work here, which is why
         * {@see Mode::Dispatcher} serves them from {@see get_dispatcher()} instead.
         *
         * @param callable(): bool $handler
         *
         * @throws Exception\NotInWorkerModeError Called outside {@see Mode::Worker} — the host hands requests
         *         to this process some other way, or not at all.
         */
        function handle_request(callable $handler): bool
        {
            return Double::runtime()->handleRequest($handler);
        }

        /**
         * Get the current dispatcher instance.
         * Returns the same instance for the life of the process.
         *
         * @throws Exception\NoDispatcherError Called outside {@see Mode::Dispatcher} — nothing dispatches
         *         work to this process, so there is nothing to return.
         */
        function get_dispatcher(): Dispatcher
        {
            return Double::runtime()->dispatcher();
        }

        /**
         * Get the handle of the client plugin that implements $type.
         * Returns the same instance for the life of the process.
         *
         * Answers in every {@see Mode}: a client plugin is called into, it does not hand out work.
         *
         * @template T of Client
         *
         * @param class-string<T> $type The plugin's own interface, such as {@see Kv\KvClient}.
         *
         * @return T
         *
         * @throws Exception\NoClientError No loaded plugin implements $type.
         */
        function get_client(string $type): Client
        {
            return Double::runtime()->client($type);
        }

        /**
         * Write a diagnostic to Rapira's log under the `app` target.
         *
         * The calling thread writes the record. While the log reader does not read, the call waits, as
         * error_log() to stderr does.
         * Never throws: diagnostics are emitted from `catch` blocks, where an exception from the logger
         * would bury the original error.
         *
         * @param array<array-key, mixed> $context Attached to the record as a single JSON string; a list
         *        encodes as a JSON array, anything else as an object.
         *        A `\Throwable` under any top-level key is serialized as a structured error — class, message,
         *        code, file, line and its chain of previous exceptions — since `json_encode()` would see none
         *        of that private state; nested deeper, it serializes as an empty object.
         *        A value that cannot be serialized does not throw either: the record is kept and the value
         *        becomes `null`, with nothing in the record marking the loss.
         */
        function log(string $message, LogLevel $level = LogLevel::Info, array $context = []): void
        {
            Double::runtime()->log($message, $level, $context);
        }

        /**
         * Live objects of this process per class, counted without referencing or flagging any of them.
         *
         * A garbage cycle the collector has not reached yet is still live here; `gc_collect_cycles()`
         * before the count leaves only what is reachable, at the cost of running the cycle's destructors.
         * Answers in every mode.
         *
         * @return array<class-string, int<1, max>> Keyed by `$object::class`.
         */
        function count_objects(): array
        {
            return Double::runtime()->countObjects();
        }

        /**
         * Live objects of this process, held weakly: the snapshot keeps none of them alive.
         *
         * Same population as {@see count_objects()}, uncollected cycles included; the returned map is not
         * in it. A lazy object is returned uninitialized. Objects created after the call never appear.
         * Answers in every mode.
         *
         * @param list<class-string> $classes Class or interface names, matched with `instanceof`; empty matches
         *        every object. Names are not autoloaded — an unloaded class has no instances to match.
         *
         * @return \WeakMap<object, null>
         */
        function get_objects(array $classes = []): \WeakMap
        {
            return Double::runtime()->objects($classes);
        }
    }

}

namespace Rapira\OpenTelemetry {

    use Rapira\Internal\Double;
    use Rapira\OpenTelemetry\Trace\Span;

    if (!\function_exists('Rapira\OpenTelemetry\export_span')) {
        /**
         * Hand a finished, sampled span to the host, which batches and exports it with its own spans.
         *
         * Never waits and never throws; a span the host has no room for is dropped. The host does not
         * sample again: the decision was taken when the span started. Nor does it apply its span limits:
         * the PHP SDK's own limits have already applied. Answers in every mode.
         *
         * Spans are exported under the host's Resource, `service.name` included, configured in
         * `rapira.toml`. `OTEL_SERVICE_NAME`, `OTEL_RESOURCE_ATTRIBUTES` and the resource detectors of the
         * PHP SDK have no effect on it.
         *
         * A span whose trace or span id breaks the format {@see Span} gives is dropped, with a warning in
         * the host log. An all-zero or malformed parent id makes the span a root, with a warning too. A
         * malformed `tracestate`, of the span or of a link, is exported as none. An end before the start
         * and an empty name are exported as they are.
         *
         * An invalid UTF-8 sequence in any string — a name, a version, a description, an attribute key
         * or value — becomes U+FFFD. A value outside its documented type is coerced, never fatal: a
         * negative time or count becomes 0, trace flags keep their low 8 bits, and an element of
         * `$events` or `$links` that is not an {@see Trace\Event} or a {@see Trace\Link} is dropped and
         * counted.
         *
         * Attributes — of the span, its events, its links and its scope — are normalized, not rejected:
         *
         * - a null value removes the attribute, as setting null does in the OpenTelemetry API;
         * - an int key becomes its decimal string; an empty key drops the attribute;
         * - a list of one scalar type stays a list, `[]` included; a list of ints and floats becomes a list
         *   of floats;
         * - any other array — a map, a nested structure, a list of mixed types or with a null — becomes a
         *   JSON string, slashes and unicode unescaped, with a NaN or an infinity inside written as the
         *   string `"NaN"`, `"Infinity"` or `"-Infinity"`;
         * - a value that cannot be encoded — an object, a resource, at any depth — drops the attribute;
         * - keys that coincide once normalized keep the last value, and the others count as dropped.
         *
         * An attribute dropped from a span, an event or a link is added to its `$droppedAttributesCount`;
         * one dropped from the scope, or removed by a null, is not counted. Counts saturate at 2^32 − 1.
         */
        function export_span(Span $span): void
        {
            Double::runtime()->exportSpan($span);
        }
    }

}

namespace {

    use Rapira\Internal\Double;

    if (!\function_exists('rapira_finish_request')) {
        /**
         * Send the response to the client now, in {@see \Rapira\Mode::Classic} and {@see \Rapira\Mode::Worker}.
         *
         * The script keeps running after it, but nothing it emits reaches the client any more. A userland
         * output handler that fails while being flushed fails the request like a fatal error.
         *
         * @throws \Error Called in {@see \Rapira\Mode::Dispatcher}: there the response belongs to the unit
         *         {@see \Rapira\Dispatcher::receive()} returned, and finalizing that unit is what sends it.
         *
         * @psalm-suppress InternalClass, InternalMethod The function belongs to this package; only
         *                 its name lives in the global namespace.
         */
        function rapira_finish_request(): bool
        {
            return Double::runtime()->finishRequest();
        }
    }

}
