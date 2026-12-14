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
        'mailbox_id',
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
     * Unique key attributes for one connection + customer thread.
     * Team rows: mailbox_id = 0. Mailbox rows: team_id = 0.
     *
     * @param int $conversationId
     * @param int $teamId
     * @param int $threadId
     * @param int $mailboxId
     * @return array{conversation_id:int,team_id:int,mailbox_id:int,thread_id:int}
     */
    public static function uniqueAttributes($conversationId, $teamId, $threadId, $mailboxId = 0)
    {
        return [
            'conversation_id' => (int) $conversationId,
            'team_id' => (int) $teamId,
            'mailbox_id' => (int) $mailboxId,
            'thread_id' => (int) $threadId,
        ];
    }

    /**
     * Store or replace the search for one team/mailbox and customer thread.
     *
     * @param int $conversationId
     * @param int $teamId
     * @param int $threadId
     * @param string $query
     * @param array $hits
     * @param string|null $error
     * @param int $mailboxId
     * @return WikiSearchCache
     */
    public static function store($conversationId, $teamId, $threadId, $query, array $hits, $error = null, $mailboxId = 0)
    {
        $row = static::firstOrNew(self::uniqueAttributes($conversationId, $teamId, $threadId, $mailboxId));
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
     * @param array<int, int> $mailboxIds
     * @return \Illuminate\Support\Collection
     */
    public static function forConnections($conversationId, $threadId, array $teamIds, array $mailboxIds = [])
    {
        $teamIds = array_values(array_filter(array_map('intval', $teamIds)));
        $mailboxIds = array_values(array_filter(array_map('intval', $mailboxIds)));
        if (!$teamIds && !$mailboxIds) {
            return collect([]);
        }

        $query = static::where('conversation_id', (int) $conversationId)
            ->where('thread_id', (int) $threadId);

        $query->where(function ($q) use ($teamIds, $mailboxIds) {
            if ($teamIds) {
                $q->where(function ($inner) use ($teamIds) {
                    $inner->whereIn('team_id', $teamIds)->where('mailbox_id', 0);
                });
            }
            if ($mailboxIds) {
                $method = $teamIds ? 'orWhere' : 'where';
                $q->{$method}(function ($inner) use ($mailboxIds) {
                    $inner->whereIn('mailbox_id', $mailboxIds)->where('team_id', 0);
                });
            }
        });

        return $query->get();
    }

    /**
     * @param int $conversationId
     * @param int $threadId
     * @param array<int, int> $teamIds
     * @return \Illuminate\Support\Collection
     */
    public static function forTeams($conversationId, $threadId, array $teamIds)
    {
        return self::forConnections($conversationId, $threadId, $teamIds, []);
    }

    /**
     * True when this connection+thread was already searched (even with zero hits).
     *
     * @param int $conversationId
     * @param int $teamId
     * @param int $threadId
     * @param int $mailboxId
     * @return bool
     */
    public static function alreadySearched($conversationId, $teamId, $threadId, $mailboxId = 0)
    {
        return static::where(self::uniqueAttributes($conversationId, $teamId, $threadId, $mailboxId))->exists();
    }
}
