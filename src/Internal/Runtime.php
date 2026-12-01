<?php

declare(strict_types=1);

namespace Rapira\Internal;

use Rapira\Client;
use Rapira\Dispatcher;
use Rapira\Exception\NoClientError;
use Rapira\Exception\NoDispatcherError;
use Rapira\Exception\NotInWorkerModeError;
use Rapira\LogLevel;
use Rapira\Mode;

/**
 * What the `Rapira\*` stub functions answer outside a Rapira process.
 *
 * Every method backs the function of the same meaning. This class answers as a process the host never
 * launched: {@see Mode::Classic}, no worker requests, no dispatcher, no client plugins. A test double extends it and is put
 * in place with {@see Double::setRuntime()}.
 *
 * @internal Extended by `rapira/testing`; tests go through its doubles.
 */
class Runtime
{
    /**
     * @see \Rapira\get_version()
     *
     * @return non-empty-string
     */
    public function version(): string
    {
        return '0.0.0';
    }

    /**
     * @see \Rapira\get_mode()
     */
    public function mode(): Mode
    {
        return Mode::Classic;
    }

    /**
     * @see \Rapira\handle_request()
     *
     * @param callable(): bool $handler
     */
    public function handleRequest(callable $handler): bool
    {
        throw new NotInWorkerModeError('Requests are only handed out in Mode::Worker');
    }

    /**
     * @see \Rapira\get_dispatcher()
     */
    public function dispatcher(): Dispatcher
    {
        throw new NoDispatcherError('Dispatcher is only available in Mode::Dispatcher');
    }

    /**
     * @see \Rapira\get_client()
     *
     * @template T of Client
     *
     * @param class-string<T> $type
     *
     * @return T
     */
    public function client(string $type): Client
    {
        throw new NoClientError(\sprintf('No plugin implements %s outside a Rapira process', $type));
    }

    /**
     * @see \Rapira\log()
     *
     * @param array<array-key, mixed> $context
     */
    public function log(string $message, LogLevel $level, array $context): void
    {
        \error_log(\json_encode([
            'level' => $level->name,
            'message' => $message,
            'context' => $context,
        ], \JSON_PARTIAL_OUTPUT_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . "\n");
    }

    /**
     * @see \rapira_finish_request()
     */
    public function finishRequest(): bool
    {
        return false;
    }
}
