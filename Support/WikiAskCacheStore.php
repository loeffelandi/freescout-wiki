<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiAskCache;

/**
 * Persistence facade for Wiki Ask cache entries with an in-memory mode for standalone tests.
 */
class WikiAskCacheStore
{
    const HISTORY_LIMIT = 25;
    const PRUNE_LIMIT = 30;

    /** @var array<int, array<string, mixed>>|null */
    private static $memory = null;

    /** @var int */
    private static $memorySeq = 1;

    /** @var int|null */
    private static $memoryClock = null;

    /**
     * Enable pure in-memory storage (for tests without Eloquent/DB).
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public static function useMemory(array $rows = [])
    {
        self::$memory = [];
        self::$memorySeq = 1;
        self::$memoryClock = null;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = isset($row['id']) ? (int) $row['id'] : self::$memorySeq++;
            if ($id >= self::$memorySeq) {
                self::$memorySeq = $id + 1;
            }
            $row['id'] = $id;
            self::$memory[] = $row;
        }
    }

    /**
     * Disable in-memory override and return to Eloquent DB mode.
     */
    public static function clearMemory()
    {
        self::$memory = null;
        self::$memorySeq = 1;
        self::$memoryClock = null;
    }

    /**
     * Deterministic clock hook for deterministic sorting tests.
     *
     * @param int|null $timestampSeconds
     */
    public static function setMemoryClock($timestampSeconds)
    {
        self::$memoryClock = $timestampSeconds === null ? null : (int) $timestampSeconds;
    }

    /**
     * @param array<int, int|string> $teamIds
     * @return string
     */
    public static function scopeHashForTeamIds(array $teamIds)
    {
        $clean = [];
        foreach ($teamIds as $id) {
            $n = (int) $id;
            if ($n > 0) {
                $clean[$n] = $n;
            }
        }
        if (!$clean) {
            return hash('sha256', 'none');
        }
        ksort($clean, SORT_NUMERIC);

        return hash('sha256', implode(',', array_values($clean)));
    }

    /**
     * Stable scope for ticket connections (teams + mailboxes + provider configs).
     * Includes each connection's effective provider config key so switching a team
     * or mailbox to another wiki instance invalidates stale cached answers.
     *
     * @param array<int, array{team_id?:int,mailbox_id?:int,provider_config_id?:string,provider?:string,base_url?:string}> $connections
     * @return string
     */
    public static function scopeHashForConnections(array $connections)
    {
        $parts = [];
        foreach ($connections as $c) {
            if (!is_array($c)) {
                continue;
            }
            $mailboxId = (int) ($c['mailbox_id'] ?? 0);
            $teamId = (int) ($c['team_id'] ?? 0);
            $cfgKey = TeamAccess::dedupeConfigKey($c);
            if ($mailboxId > 0) {
                $token = 'm'.$mailboxId.':'.$cfgKey;
                $parts[$token] = $token;
            } elseif ($teamId > 0) {
                $token = 't'.$teamId.':'.$cfgKey;
                $parts[$token] = $token;
            }
        }
        if (!$parts) {
            return hash('sha256', 'none');
        }
        ksort($parts, SORT_STRING);

        return hash('sha256', implode(',', array_values($parts)));
    }

    /**
     * @param string $question
     * @return string
     */
    public static function normalizeQuestion($question)
    {
        $s = trim((string) $question);
        $s = preg_replace('/\s+/u', ' ', $s);
        $s = $s === null ? '' : trim($s);
        if ($s === '') {
            return '';
        }

        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }

    /**
     * @param string $question
     * @return string
     */
    public static function requestHashForQuestion($question)
    {
        return hash('sha256', 'q:'.self::normalizeQuestion($question));
    }

    /**
     * @param int $threadId
     * @return string
     */
    public static function requestHashForTicket($threadId)
    {
        return hash('sha256', 'ticket:'.max(0, (int) $threadId));
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param string $requestHash
     * @return array<string, mixed>|null
     */
    public static function findMatch($conversationId, $scopeHash, $requestHash)
    {
        $cid = (int) $conversationId;
        $scope = (string) $scopeHash;
        $req = (string) $requestHash;
        if ($cid <= 0 || $scope === '' || $req === '') {
            return null;
        }

        if (self::$memory !== null) {
            foreach (self::$memory as $row) {
                if ((int) ($row['conversation_id'] ?? 0) === $cid
                    && (string) ($row['scope_hash'] ?? '') === $scope
                    && (string) ($row['request_hash'] ?? '') === $req) {
                    return self::formatRow($row);
                }
            }

            return null;
        }

        if (!self::dbAvailable()) {
            return null;
        }

        try {
            return WikiAskCache::findMatch($cid, $scope, $req);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param string $requestHash
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public static function storeEntry($conversationId, $scopeHash, $requestHash, array $data)
    {
        $cid = (int) $conversationId;
        $scope = (string) $scopeHash;
        $req = (string) $requestHash;
        if ($cid <= 0 || $scope === '' || $req === '') {
            return null;
        }

        $fromTicket = !empty($data['from_ticket']);
        $threadId = $fromTicket ? max(0, (int) ($data['thread_id'] ?? 0)) : 0;
        $question = $fromTicket ? '' : trim((string) ($data['question'] ?? ''));
        $searchQuery = trim((string) ($data['search_query'] ?? ''));
        if (function_exists('mb_substr')) {
            $searchQuery = mb_substr($searchQuery, 0, 512);
        } else {
            $searchQuery = substr($searchQuery, 0, 512);
        }
        $answer = (string) ($data['answer'] ?? '');
        $answerHtml = (string) ($data['answer_html'] ?? '');
        $sources = is_array($data['sources'] ?? null) ? array_values($data['sources']) : [];

        if (self::$memory !== null) {
            $now = self::$memoryClock !== null ? self::$memoryClock : time();
            $foundIdx = null;
            foreach (self::$memory as $idx => $row) {
                if ((int) ($row['conversation_id'] ?? 0) === $cid
                    && (string) ($row['scope_hash'] ?? '') === $scope
                    && (string) ($row['request_hash'] ?? '') === $req) {
                    $foundIdx = $idx;
                    break;
                }
            }

            $record = [
                'id' => $foundIdx !== null ? (int) self::$memory[$foundIdx]['id'] : self::$memorySeq++,
                'conversation_id' => $cid,
                'scope_hash' => $scope,
                'request_hash' => $req,
                'from_ticket' => $fromTicket,
                'thread_id' => $threadId,
                'question' => $question,
                'search_query' => $searchQuery,
                'answer' => $answer,
                'answer_html' => $answerHtml,
                'sources' => $sources,
                'updated_ts' => $now * 1000,
            ];
            if ($foundIdx !== null) {
                self::$memory[$foundIdx] = $record;
            } else {
                self::$memory[] = $record;
            }

            self::pruneMemoryScope($cid, $scope);

            return self::formatRow($record);
        }

        if (!self::dbAvailable()) {
            return null;
        }

        try {
            return WikiAskCache::storeEntry($cid, $scope, $req, [
                'from_ticket' => $fromTicket,
                'thread_id' => $threadId,
                'question' => $question,
                'search_query' => $searchQuery,
                'answer' => $answer,
                'answer_html' => $answerHtml,
                'sources' => $sources,
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public static function historyForScope($conversationId, $scopeHash, $limit = self::HISTORY_LIMIT)
    {
        $cid = (int) $conversationId;
        $scope = (string) $scopeHash;
        $limit = max(1, min(self::PRUNE_LIMIT, (int) $limit));
        if ($cid <= 0 || $scope === '') {
            return [];
        }

        if (self::$memory !== null) {
            $matches = [];
            foreach (self::$memory as $row) {
                if ((int) ($row['conversation_id'] ?? 0) === $cid
                    && (string) ($row['scope_hash'] ?? '') === $scope) {
                    $matches[] = $row;
                }
            }
            usort($matches, function ($a, $b) {
                $ta = (int) ($a['updated_ts'] ?? 0);
                $tb = (int) ($b['updated_ts'] ?? 0);
                if ($ta !== $tb) {
                    return $tb <=> $ta;
                }

                return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
            });

            return array_map([self::class, 'formatRow'], array_slice($matches, 0, $limit));
        }

        if (!self::dbAvailable()) {
            return [];
        }

        try {
            return WikiAskCache::historyForScope($cid, $scope, $limit);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param string $requestHash
     * @return bool
     */
    public static function deleteForScope($conversationId, $scopeHash, $requestHash)
    {
        $cid = (int) $conversationId;
        $scope = (string) $scopeHash;
        $req = trim((string) $requestHash);
        if ($cid <= 0 || $scope === '' || $req === '') {
            return false;
        }

        if (self::$memory !== null) {
            $deleted = false;
            $kept = [];
            foreach (self::$memory as $row) {
                $same = (int) ($row['conversation_id'] ?? 0) === $cid
                    && (string) ($row['scope_hash'] ?? '') === $scope
                    && ((string) ($row['request_hash'] ?? '') === $req
                        || (ctype_digit($req) && (int) ($row['id'] ?? 0) === (int) $req));
                if ($same) {
                    $deleted = true;
                    continue;
                }
                $kept[] = $row;
            }
            self::$memory = $kept;

            return $deleted;
        }

        if (!self::dbAvailable()) {
            return false;
        }

        try {
            return WikiAskCache::deleteForScope($cid, $scope, $req);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array<int, int> $conversationIds
     */
    public static function forgetConversationIds(array $conversationIds)
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $conversationIds), function ($id) {
            return $id > 0;
        })));
        if (!$clean) {
            return;
        }

        if (self::$memory !== null) {
            $lookup = array_flip($clean);
            self::$memory = array_values(array_filter(self::$memory, function ($row) use ($lookup) {
                return !isset($lookup[(int) ($row['conversation_id'] ?? 0)]);
            }));

            return;
        }

        if (!self::dbAvailable()) {
            return;
        }

        try {
            WikiAskCache::whereIn('conversation_id', $clean)->delete();
        } catch (\Throwable $e) {
            // Table may not exist yet during partial migrations.
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function formatRow(array $row)
    {
        $sources = $row['sources'] ?? [];
        if (!is_array($sources) && isset($row['sources_json'])) {
            $decoded = json_decode((string) $row['sources_json'], true);
            $sources = is_array($decoded) ? $decoded : [];
        }
        $reqHash = (string) ($row['request_hash'] ?? '');
        $ts = isset($row['updated_ts']) ? (int) $row['updated_ts'] : (time() * 1000);

        return [
            'id' => (int) ($row['id'] ?? 0),
            'key' => $reqHash,
            'request_hash' => $reqHash,
            'from_ticket' => !empty($row['from_ticket']),
            'thread_id' => (int) ($row['thread_id'] ?? 0),
            'question' => (string) ($row['question'] ?? ''),
            'search_query' => (string) ($row['search_query'] ?? ''),
            'answer' => (string) ($row['answer'] ?? ''),
            'answer_html' => (string) ($row['answer_html'] ?? ''),
            'sources' => array_values($sources),
            'updated_ts' => $ts,
        ];
    }

    /**
     * @param int $cid
     * @param string $scope
     */
    private static function pruneMemoryScope($cid, $scope)
    {
        $scoped = [];
        $others = [];
        foreach (self::$memory as $row) {
            if ((int) ($row['conversation_id'] ?? 0) === $cid
                && (string) ($row['scope_hash'] ?? '') === $scope) {
                $scoped[] = $row;
            } else {
                $others[] = $row;
            }
        }
        if (count($scoped) <= self::PRUNE_LIMIT) {
            return;
        }
        usort($scoped, function ($a, $b) {
            $ta = (int) ($a['updated_ts'] ?? 0);
            $tb = (int) ($b['updated_ts'] ?? 0);
            if ($ta !== $tb) {
                return $tb <=> $ta;
            }

            return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
        });
        self::$memory = array_merge($others, array_slice($scoped, 0, self::PRUNE_LIMIT));
    }

    /**
     * @return bool
     */
    private static function dbAvailable()
    {
        return class_exists(\Illuminate\Database\Eloquent\Model::class)
            && class_exists(WikiAskCache::class);
    }
}
