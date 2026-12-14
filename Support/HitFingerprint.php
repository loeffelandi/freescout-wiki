<?php

namespace Modules\Wiki\Support;

/**
 * Stable fingerprint for a hit list so the sidebar can skip redraws.
 */
class HitFingerprint
{
    /**
     * @param array $hits
     * @return string
     */
    public static function make(array $hits)
    {
        $ids = [];
        foreach ($hits as $hit) {
            if (!empty($hit['id'])) {
                $ids[] = (string) $hit['id'];
            }
        }
        sort($ids);

        return sha1(implode('|', $ids));
    }
}
