<?php

namespace Modules\Wiki\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Wiki\Support\WikiAskCacheStore;

/**
 * Cached Wiki Ask answers scoped by conversation and agent team set.
 */
class WikiAskCache extends Model
{
    protected $table = 'wiki_ask_cache';

    protected $fillable = [
        'conversation_id',
        'scope_hash',
        'request_hash',
        'from_ticket',
        'thread_id',
        'question',
        'search_query',
        'answer',
        'answer_html',
        'sources_json',
    ];

    protected $casts = [
        'from_ticket' => 'boolean',
    ];

    /**
     * @param array<int, int|string> $teamIds
     * @return string
     */
    public static function scopeHashForTeamIds(array $teamIds)
    {
        return WikiAskCacheStore::scopeHashForTeamIds($teamIds);
    }

    /**
     * @param string $question
     * @return string
     */
    public static function requestHashForQuestion($question)
    {
        return WikiAskCacheStore::requestHashForQuestion($question);
    }

    /**
     * @param int $threadId
     * @return string
     */
    public static function requestHashForTicket($threadId)
    {
        return WikiAskCacheStore::requestHashForTicket($threadId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sources()
    {
        $decoded = json_decode((string) $this->sources_json, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArrayPayload()
    {
        $ts = $this->updated_at ? ($this->updated_at->getTimestamp() * 1000) : (time() * 1000);

        return WikiAskCacheStore::formatRow([
            'id' => (int) $this->id,
            'conversation_id' => (int) $this->conversation_id,
            'scope_hash' => (string) $this->scope_hash,
            'request_hash' => (string) $this->request_hash,
            'from_ticket' => (bool) $this->from_ticket,
            'thread_id' => (int) $this->thread_id,
            'question' => (string) $this->question,
            'search_query' => (string) $this->search_query,
            'answer' => (string) $this->answer,
            'answer_html' => (string) $this->answer_html,
            'sources' => $this->sources(),
            'updated_ts' => $ts,
        ]);
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param string $requestHash
     * @return array<string, mixed>|null
     */
    public static function findMatch($conversationId, $scopeHash, $requestHash)
    {
        $row = static::where('conversation_id', (int) $conversationId)
            ->where('scope_hash', (string) $scopeHash)
            ->where('request_hash', (string) $requestHash)
            ->first();

        return $row ? $row->toArrayPayload() : null;
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param string $requestHash
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function storeEntry($conversationId, $scopeHash, $requestHash, array $data)
    {
        $cid = (int) $conversationId;
        $scope = (string) $scopeHash;
        $req = (string) $requestHash;

        $row = static::where('conversation_id', $cid)
            ->where('scope_hash', $scope)
            ->where('request_hash', $req)
            ->first();
        if (!$row) {
            $row = new static();
            $row->conversation_id = $cid;
            $row->scope_hash = $scope;
            $row->request_hash = $req;
        }

        $fromTicket = !empty($data['from_ticket']);
        $row->from_ticket = $fromTicket;
        $row->thread_id = $fromTicket ? max(0, (int) ($data['thread_id'] ?? 0)) : 0;
        $row->question = $fromTicket ? '' : trim((string) ($data['question'] ?? ''));
        $searchQuery = trim((string) ($data['search_query'] ?? ''));
        $row->search_query = function_exists('mb_substr') ? mb_substr($searchQuery, 0, 512) : substr($searchQuery, 0, 512);
        $row->answer = (string) ($data['answer'] ?? '');
        $row->answer_html = (string) ($data['answer_html'] ?? '');
        $sources = is_array($data['sources'] ?? null) ? array_values($data['sources']) : [];
        $row->sources_json = json_encode($sources);
        $row->updated_at = $row->freshTimestamp();
        $row->save();

        // Keep per-scope history bounded.
        $excessIds = static::where('conversation_id', $cid)
            ->where('scope_hash', $scope)
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->skip(WikiAskCacheStore::PRUNE_LIMIT)
            ->take(100)
            ->pluck('id')
            ->all();
        if ($excessIds) {
            static::whereIn('id', $excessIds)->delete();
        }

        return $row->toArrayPayload();
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public static function historyForScope($conversationId, $scopeHash, $limit = WikiAskCacheStore::HISTORY_LIMIT)
    {
        $rows = static::where('conversation_id', (int) $conversationId)
            ->where('scope_hash', (string) $scopeHash)
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(max(1, (int) $limit))
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[] = $row->toArrayPayload();
        }

        return $out;
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param string $requestHash
     * @return bool
     */
    public static function deleteForScope($conversationId, $scopeHash, $requestHash)
    {
        $req = trim((string) $requestHash);
        if ($req === '') {
            return false;
        }

        $query = static::where('conversation_id', (int) $conversationId)
            ->where('scope_hash', (string) $scopeHash);

        $deleted = (clone $query)->where('request_hash', $req)->delete();
        if ($deleted > 0) {
            return true;
        }
        if (ctype_digit($req)) {
            return $query->where('id', (int) $req)->delete() > 0;
        }

        return false;
    }
}
