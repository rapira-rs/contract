<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry\Trace;

/**
 * The span kinds of OpenTelemetry, one to one.
 */
enum SpanKind
{
    case Internal;
    case Server;
    case Client;
    case Producer;
    case Consumer;
}
