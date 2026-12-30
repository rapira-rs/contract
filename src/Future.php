<?php

declare(strict_types=1);

namespace Rapira;

use Rapira\Exception\TimeoutException;

/**
 * An operation the host has started and PHP collects later. A client plugin's verbs that reach a
 * backend return one; the call itself sends the request and never waits.
 *
 * Operations nobody has awaited yet are not ordered relative to each other, even on one key: the
 * host may run them on different connections. To read a write back, await the write first:
 *
 * ```php
 * $cache->set('k', 'new');          // not awaited
 * $cache->get('k')->await();        // 'new' or the previous value
 *
 * $cache->set('k', 'new')->await();
 * $cache->get('k')->await();        // 'new'
 * ```
 *
 * The operation runs to completion whether or not the Future is awaited, and outlives the object and
 * the unit of work it was started in. A failure nobody awaited goes to the host log.
 *
 * @template-covariant T
 */
interface Future
{
    /**
     * Whether the outcome has arrived — a value or a failure, a backend timeout included. Never waits.
     */
    public function isComplete(): bool;

    /**
     * The operation's result. Blocks the worker thread while waiting, even inside a fiber. Use
     * {@see self::isComplete()} if other fibers on this worker must continue to run. Once the
     * outcome has arrived, every call returns the same value or throws the same exception.
     *
     * @param int<-1, max> $timeout Microseconds to wait; -1 waits indefinitely, 0 does not wait at all.
     *        Bounds this wait only: the operation goes on, and the Future can be awaited again.
     *
     * @return T
     *
     * @throws TimeoutException The outcome did not arrive within $timeout.
     * @throws \Throwable The operation's own failure, as its plugin documents it.
     */
    public function await(int $timeout = -1): mixed;
}
