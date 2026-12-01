<?php

declare(strict_types=1);

namespace Rapira;

/**
 * A client plugin's handle: the plugin this process calls into, as opposed to one that feeds it work.
 * Obtain it from {@see get_client()} by the plugin's own interface.
 *
 * ```php
 * $cache = \Rapira\get_client(\Rapira\Kv\KvClient::class)->getStorage('cache');
 * ```
 *
 * Each client plugin extends this with its own interface, and exactly one plugin implements each such
 * interface — that is what makes the interface enough to find the plugin. Picking one of the plugin's
 * configured resources is the plugin's own vocabulary.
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
