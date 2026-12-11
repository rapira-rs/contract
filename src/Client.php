<?php

declare(strict_types=1);

namespace Rapira;

/**
 * A client plugin's handle: the plugin this process calls into, as opposed to one that feeds it work.
 * Each client plugin extends this with its own interface and hands it out from a `get_client()` in its
 * own namespace:
 *
 * ```php
 * $cache = \Rapira\Kv\get_client()->getStorage('cache');
 * ```
 *
 * Picking one of the plugin's configured resources is the plugin's own vocabulary.
 */
interface Client
{
    /**
     * Plugin identity, matching its root TOML section: "kv".
     *
     * @return non-empty-string
     */
    public function name(): string;
}
