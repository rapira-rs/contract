<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry\Trace;

use Rapira\OpenTelemetry\Scope;

/**
 * A finished span, as {@see \Rapira\OpenTelemetry\export_span()} takes it.
 *
 * Only a span sampled on the PHP side is handed over; one that is recorded but not sampled is not.
 */
final readonly class Span
{
    /**
     * @param non-empty-string $traceId 32 lowercase hex digits, not all zero.
     * @param non-empty-string $spanId 16 lowercase hex digits, not all zero.
     * @param non-empty-string|null $parentSpanId Same format as `$spanId`; null for a root span, not the
     *        all-zero id the PHP SDK reports for a missing parent.
     * @param int<0, max> $startTime Nanoseconds since the Unix epoch.
     * @param int<0, max> $endTime Nanoseconds since the Unix epoch.
     * @param array<array-key, mixed> $attributes Normalized as {@see \Rapira\OpenTelemetry\export_span()}
     *        describes.
     * @param list<Event> $events
     * @param list<Link> $links
     * @param bool $parentIsRemote The parent span context came from another process. Ignored without
     *        a parent.
     * @param string $traceState W3C `tracestate` of the span context, `''` for none.
     * @param int<0, max> $droppedAttributesCount Attributes the producer discarded before handing the
     *        span over; the host adds those it drops itself.
     * @param int<0, max> $droppedEventsCount Events the producer discarded; the host adds those it drops
     *        itself.
     * @param int<0, max> $droppedLinksCount Links the producer discarded; the host adds those it drops
     *        itself.
     */
    public function __construct(
        public string $traceId,
        public string $spanId,
        public ?string $parentSpanId,
        public string $name,
        public SpanKind $kind,
        public int $startTime,
        public int $endTime,
        public Scope $scope,
        public Status $status = new Status(),
        public array $attributes = [],
        public array $events = [],
        public array $links = [],
        public bool $parentIsRemote = false,
        public string $traceState = '',
        public int $droppedAttributesCount = 0,
        public int $droppedEventsCount = 0,
        public int $droppedLinksCount = 0,
    ) {}
}
