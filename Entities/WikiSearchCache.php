<?php

namespace Modules\Wiki\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Wiki\Support\HitFingerprint;

class WikiSearchCache extends Model
{
    protected $table = 'wiki_search_cache';

    protected $fillable = [
        'conversation_id',
        'team_id',
        'thread_id',
        'query',
        'hits_json',
        'fingerprint',
        'error',
    ];

    /**
     * @return array
     */
    public function hits()
    {
        $decoded = json_decode((string) $this->hits_json, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array $hits
     * @return string
     */
    public static function fingerprintHits(array $hits)
    {
        return HitFingerprint::make($hits);
    }

    /**
     * Store or replace the search for one team and customer thread.
     *
     * @param int $conversationId
     * @param int $teamId
     * @param int $threadId
     * @param string $query
     * @param array $hits
     * @param string|null $error
     * @return WikiSearchCache
     */
    public static function store($conversationId, $teamId, $threadId, $query, array $hits, $error = null)
    {
        $row = static::firstOrNew([
            'conversation_id' => (int) $conversationId,
            'team_id' => (int) $teamId,
            'thread_id' => (int) $threadId,
        ]);
        $row->query = (string) $query;
        $row->hits_json = json_encode(array_values($hits));
        $row->fingerprint = self::fingerprintHits($hits);
        $row->error = $error;
        $row->save();

        return $row;
    }

    /**
     * @param int $conversationId
     * @param int $threadId
     * @param array<int, int> $teamIds
     * @return \Illuminate\Support\Collection
     */
    public static function forTeams($conversationId, $threadId, array $teamIds)
    {
        if (!$teamIds) {
            return collect([]);
        }

        return static::where('conversation_id', (int) $conversationId)
            ->where('thread_id', (int) $threadId)
            ->whereIn('team_id', array_map('intval', $teamIds))
            ->get();
    }

    /**
     * True when this team+thread was already searched (even with zero hits).
     *
     * @param int $conversationId
     * @param int $teamId
     * @param int $threadId
     * @return bool
     */
    public static function alreadySearched($conversationId, $teamId, $threadId)
    {
        return static::where('conversation_id', (int) $conversationId)
            ->where('team_id', (int) $teamId)
            ->where('thread_id', (int) $threadId)
            ->exists();
    }
}
