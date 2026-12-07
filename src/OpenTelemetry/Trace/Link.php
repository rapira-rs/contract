<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry\Trace;

/**
 * A reference from a span to a span of another trace or another branch of its own, such as the
 * producer of a message a consumer span handles.
 *
 * Unlike a span's, the ids may be all zero: the host exports such a link as given, and whether an
 * invalid span context is worth linking is the producer's call. A link whose ids are not lowercase
 * hex of the right length is dropped and added to the span's `$droppedLinksCount`; the span itself is
 * kept.
 */
final readonly class Link
{
    /**
     * @param non-empty-string $traceId 32 lowercase hex digits.
     * @param non-empty-string $spanId 16 lowercase hex digits.
     * @param int<0, 255> $traceFlags W3C `trace-flags` of the linked context: `0x01` is sampled.
     * @param bool $isRemote The linked span context came from another process.
     * @param string $traceState W3C `tracestate` of the linked context, `''` for none.
     * @param array<array-key, mixed> $attributes Normalized as {@see \Rapira\OpenTelemetry\export_span()}
     *        describes.
     * @param int<0, max> $droppedAttributesCount Attributes the producer discarded before handing the
     *        link over.
     */
    public function __construct(
        public string $traceId,
        public string $spanId,
        public int $traceFlags = 0,
        public bool $isRemote = false,
        public string $traceState = '',
        public array $attributes = [],
        public int $droppedAttributesCount = 0,
    ) {}
}
