<?php

declare(strict_types=1);

namespace Rapira\OpenTelemetry\Trace;

/**
 * The status codes of OpenTelemetry, one to one.
 */
enum StatusCode
{
    case Unset;
    case Ok;
    case Error;
}
