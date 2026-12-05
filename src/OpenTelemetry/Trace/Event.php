<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry\Trace;

/**
 * A timestamped annotation on a span — `exception` with its `exception.*` attributes among them.
 */
final readonly class Event
{
    /**
     * @param int<0, max> $time Nanoseconds since the Unix epoch.
     * @param array<array-key, mixed> $attributes Normalized as {@see \Rapira\OpenTelemetry\export_span()}
     *        describes.
     * @param int<0, max> $droppedAttributesCount Attributes the producer discarded before handing the
     *        event over.
     */
    public function __construct(
        public string $name,
        public int $time,
        public array $attributes = [],
        public int $droppedAttributesCount = 0,
    ) {}
}
