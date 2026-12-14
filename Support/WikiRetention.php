<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Entities\WikiSearchCache;
use Modules\Wiki\Entities\WikiShareSend;

/**
 * Drops wiki rows when a FreeScout conversation is removed.
 */
class WikiRetention
{
    /**
     * @param array $ids
     * @param callable|null $deleter function(int[]): void used by tests
     * @return int number of conversation ids forgotten
     */
    public static function forgetConversationIds($ids, $deleter = null)
    {
        $clean = [];
        foreach ((array) $ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        $clean = array_values($clean);
        if (!$clean) {
            return 0;
        }
        if (is_callable($deleter)) {
            $deleter($clean);

            return count($clean);
        }

        WikiLink::whereIn('conversation_id', $clean)->delete();
        WikiSearchCache::whereIn('conversation_id', $clean)->delete();
        if (class_exists(WikiShareSend::class)) {
            try {
                WikiShareSend::whereIn('conversation_id', $clean)->delete();
            } catch (\Throwable $e) {
                // Table may not exist yet during partial migrations.
            }
        }
        WikiAskCacheStore::forgetConversationIds($clean);

        return count($clean);
    }
}
