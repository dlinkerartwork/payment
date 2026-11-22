<?php

namespace App\Support;

/**
 * A router write is never allowed to update local subscription status unless
 * the caller reports an acknowledged operation. No router/DB access here:
 * callbacks allow a safe isolated test with fake transports.
 *
 * Acknowledged != independently verified router state. Cron --apply remains
 * separately blocked until real router verification is complete.
 */
class RouterStatusCommitter
{
    public static function commit(callable $routerWrite, callable $saveStatus)
    {
        // A network/RouterOS exception propagates without any DB write.
        if ($routerWrite() !== true) {
            return false;
        }

        $saveStatus();
        return true;
    }

    /**
     * RouterOS Client::query(...)->read() may return [] for an acknowledged
     * set operation. Reject error/trap replies, false, and null; never treat
     * a missing response as proof of success.
     */
    public static function routerOsAcknowledged($reply)
    {
        if ($reply === false || $reply === null) {
            return false;
        }
        if (is_array($reply)) {
            if (array_key_exists('!trap', $reply) || array_key_exists('!fatal', $reply)
                || array_key_exists('trap', $reply) || array_key_exists('error', $reply)
                || array_key_exists('message', $reply)) {
                return false;
            }
            foreach ($reply as $item) {
                if (is_array($item) && (
                    isset($item['!trap']) || isset($item['!fatal'])
                    || isset($item['trap']) || isset($item['error'])
                    || isset($item['message'])
                )) {
                    return false;
                }
            }
            return true;
        }

        return $reply === true;
    }
}
