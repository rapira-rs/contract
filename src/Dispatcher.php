<?php

declare(strict_types=1);

namespace Rapira;

use Rapira\Exception\ClosedException;
use Rapira\Exception\TimeoutException;

/**
 * The plugin surface this worker's pool serves. Obtain it from {@see get_dispatcher()}.
 *
 * ```php
 * $dispatcher = \Rapira\get_dispatcher();
 *
 * try {
 *     while (true) {
 *         try {
 *             $work = $dispatcher->receive(1_000_000);
 *         } catch (TimeoutException) {
 *             $tracer->flush(); // a quiet second — time for periodic chores
 *             continue;
 *         }
 *         // $work carries the request data and the verbs that finalize it
 *     }
 * } catch (ClosedException) {
 *     // drained: finish what is in flight and leave
 * }
 * ```
 *
 * Plugins narrow {@see self::receive()}, {@see self::tryReceive()} and {@see self::getInfo()} to their
 * own types.
 */
interface Dispatcher
{
    /**
     * Plugin identity, matching its root TOML section: "grpc", "http", "queue".
     *
     * @return non-empty-string
     */
    public function name(): string;

    /**
     * Take a unit of work if one is available right now. Never blocks.
     *
     * @return Work|null Returns null if no unit is ready or the worker holds 128 unfinished units.
     * @throws ClosedException No more work will arrive for this app instance.
     */
    public function tryReceive(): ?Work;

    /**
     * Wait up to $timeout for the next unit of work.
     *
     * A wait blocks the worker thread, even inside a fiber. Use {@see self::tryReceive()}
     * if other fibers on this worker must continue to run.
     *
     * A worker can hold up to 128 unfinished units. Finalize a unit to make room for another.
     * A stop or app restart takes priority over this limit.
     *
     * @param int<-1, max> $timeout Time in microseconds. Use -1 to wait indefinitely or 0 to return immediately.
     * @throws TimeoutException No unit became available in time, or $timeout is zero at the limit.
     * @throws ClosedException No more work will arrive for this app instance. A stop or an app
     *         restart throws it into a call that is already waiting.
     * @throws \Error The worker holds 128 unfinished units and $timeout is not zero.
     */
    public function receive(int $timeout = -1): Work;

    /**
     * Live plugin counters. Observability only — never a control-flow source.
     */
    public function getInfo(): DispatcherInfo;
}
