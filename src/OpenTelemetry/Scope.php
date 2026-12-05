<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry;

/**
 * The instrumentation scope that produced a record: the library or component, not the application —
 * the application is the host's Resource.
 */
final readonly class Scope
{
    /**
     * @param string $name The instrumentation library, as it named its tracer:
     *        `io.opentelemetry.contrib.php.psr15`.
     * @param array<array-key, mixed> $attributes Normalized as {@see \Rapira\OpenTelemetry\export_span()}
     *        describes.
     */
    public function __construct(
        public string $name,
        public ?string $version = null,
        public ?string $schemaUrl = null,
        public array $attributes = [],
    ) {}
}
