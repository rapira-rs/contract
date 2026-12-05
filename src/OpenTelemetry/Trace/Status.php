<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry\Trace;

/**
 * How the operation a span covers ended.
 */
final readonly class Status
{
    /**
     * @param string $description Exported only with {@see StatusCode::Error}; the host drops it otherwise.
     */
    public function __construct(
        public StatusCode $code = StatusCode::Unset,
        public string $description = '',
    ) {}
}
