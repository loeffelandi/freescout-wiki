<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Entities\WikiSearchCache;
use Modules\Wiki\Entities\WikiShareSend;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\WikiAsk;

/**
 * Assembles sidebar data for one agent and ticket.
 */
class TicketPanel
{
    /**
     * @param \App\User $user
     * @param \App\Conversation $conversation
     * @return array{allowed:bool,thread_id:int,query:string,hits:array,errors:array,links:array,empty_reason:?string}
     */
    public static function payload($user, $conversation)
    {
        $empty = [
            'allowed' => false,
            'thread_id' => 0,
            'query' => '',
            'hits' => [],
            'errors' => [],
            'links' => [],
            'drafts' => [],
            'shares_sent' => [],
            'empty_reason' => 'forbidden',
        ];
        if (!$user || !$conversation) {
            return $empty;
        }
        if (!$conversation->userHasAccessToMailbox((int) $user->id)) {
            return $empty;
        }

        $thread = self::latestCustomerThread($conversation);
        $threadId = $thread ? (int) $thread->id : 0;
        $access = new TeamAccess(app(ProviderRegistry::class));
        $connections = $access->connectionsForUser($user);
        $teamIds = array_map(function ($c) {
            return (int) $c['team_id'];
        }, $connections);

        $hits = [];
        $errors = [];
        $query = '';
        if ($threadId && $teamIds) {
            $rows = WikiSearchCache::forTeams((int) $conversation->id, $threadId, $teamIds);
            $seen = [];
            foreach ($rows as $row) {
                if ($query === '') {
                    $query = (string) $row->query;
                }
                if ($row->error) {
                    $errors[] = [
                        'team_id' => (int) $row->team_id,
                        'error' => (string) $row->error,
                    ];
                }
                foreach ($row->hits() as $hit) {
                    $key = (isset($hit['provider']) ? $hit['provider'] : '').':'.(isset($hit['id']) ? $hit['id'] : '');
                    if ($key === ':' || isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $hits[] = $hit;
                }
            }
        }

        $links = [];
        foreach (WikiLink::forConversation((int) $conversation->id) as $link) {
            $links[] = [
                'id' => (int) $link->id,
                'provider' => (string) $link->provider,
                'document_id' => (string) $link->document_id,
                'title' => (string) $link->title,
                'collection' => $link->collection,
                // URL is stored for link identity; the sidebar never opens it as a reading target.
                'url' => (string) $link->url,
            ];
        }

        $drafts = self::draftCapabilities($user, $connections);

        $sharesSent = [];
        $baseUrls = [];
        foreach ($connections as $c) {
            $u = isset($c['base_url']) ? (string) $c['base_url'] : '';
            if ($u !== '' && InstanceSettings::isValidBaseUrl($u)) {
                $baseUrls[$u] = true;
            }
        }
        try {
            foreach (WikiShareSend::sentForConversation((int) $conversation->id) as $send) {
                $rawUrl = (string) $send->url;
                $safeUrl = '';
                foreach (array_keys($baseUrls) as $baseUrl) {
                    $candidate = OutlineUrl::sanitizeStoredUrl($baseUrl, $rawUrl);
                    if ($candidate !== '' && OutlineUrl::sameOrigin($baseUrl, $candidate)) {
                        $safeUrl = $candidate;
                        break;
                    }
                }
                if ($safeUrl === '') {
                    continue;
                }
                $sharesSent[] = [
                    'id' => (int) $send->id,
                    'provider' => (string) $send->provider,
                    'document_id' => (string) $send->document_id,
                    'title' => (string) $send->title,
                    'url' => $safeUrl,
                ];
            }
        } catch (\Throwable $e) {
            $sharesSent = [];
        }

        $emptyReason = null;
        if (!$connections) {
            $emptyReason = 'no_team';
        } elseif (!$hits && !$errors) {
            $emptyReason = 'no_hits';
        }

        $askEnabled = InstanceSettings::hasAiEndpoint();
        $askPrefill = '';
        if ($askEnabled && $thread) {
            $askPrefill = WikiAsk::prefillQuestion(
                (string) $conversation->subject,
                (string) ($thread->body ?: '')
            );
        }

        return [
            'allowed' => true,
            'thread_id' => $threadId,
            'query' => $query,
            'hits' => $hits,
            'errors' => $errors,
            'links' => $links,
            'drafts' => $drafts,
            'shares_sent' => $sharesSent,
            'base_urls' => array_keys($baseUrls),
            'empty_reason' => $emptyReason,
            'fingerprint' => WikiSearchCache::fingerprintHits($hits),
            'ask_enabled' => $askEnabled,
            'ask_prefill' => $askPrefill,
        ];
    }

    /**
     * Per-team draft placement capability for the sidebar (no secrets).
     *
     * @param \App\User $user
     * @param array $connections
     * @return array<int, array{team_id:int,team_name:string,mode:string,can_create:bool,block_reason:?string}>
     */
    public static function draftCapabilities($user, ?array $connections = null)
    {
        $access = new TeamAccess(app(ProviderRegistry::class));
        if ($connections === null) {
            $connections = $access->connectionsForUser($user);
        }
        $registry = app(ProviderRegistry::class);
        $out = [];
        foreach ($connections as $row) {
            $team = class_exists('\Team') ? \Team::findTeam((int) $row['team_id']) : null;
            $full = $team ? TeamConnection::get($team) : null;
            if (!$full) {
                continue;
            }
            $provider = $registry->get($full['provider']);
            if (!$provider) {
                continue;
            }
            $baseUrl = isset($full['base_url']) ? (string) $full['base_url'] : (isset($row['base_url']) ? (string) $row['base_url'] : '');
            $cacheKey = 'wiki.draftcap.'.(int) $row['team_id'].'.'
                .(isset($full['settings_rev']) ? (string) $full['settings_rev'] : '').'.'
                .md5($baseUrl.'|'.$full['draft_mode'].'|'.$full['draft_place_type'].'|'.$full['draft_place_id']);
            if (class_exists('\Cache')) {
                $cached = \Cache::get($cacheKey);
                if (is_array($cached) && array_key_exists('can_create', $cached)) {
                    $out[] = $cached;
                    continue;
                }
            }
            $cap = DraftPlacement::capability(array_merge($full, [
                'team_id' => (int) $row['team_id'],
                'team_name' => (string) $row['team_name'],
            ]), $provider, $baseUrl);
            $public = [
                'team_id' => $cap['team_id'],
                'team_name' => $cap['team_name'],
                'mode' => $cap['mode'],
                'can_create' => (bool) $cap['can_create'],
                'block_reason' => $cap['block_reason'],
            ];
            if (class_exists('\Cache')) {
                \Cache::put($cacheKey, $public, 5);
            }
            $out[] = $public;
        }

        return $out;
    }

    /**
     * Re-run search for the agent's teams (background refresh or manual query).
     *
     * @param \App\User $user
     * @param \App\Conversation $conversation
     * @param string|null $overrideQuery
     * @param bool $persist when true, write cache (background same-query refresh)
     * @return array
     */
    public static function searchNow($user, $conversation, $overrideQuery = null, $persist = false)
    {
        if (!$user || !$conversation || !$conversation->userHasAccessToMailbox((int) $user->id)) {
            return TeamAccess::scrubSecrets([
                'allowed' => false,
                'hits' => [],
                'errors' => [],
                'fingerprint' => '',
                'query' => '',
            ]);
        }

        $thread = self::latestCustomerThread($conversation);
        $threadId = $thread ? (int) $thread->id : 0;
        $query = $overrideQuery !== null ? trim((string) $overrideQuery) : '';
        if ($query === '' && $thread) {
            $query = SearchQuery::fromMail((string) $conversation->subject, (string) $thread->body);
        }

        $access = new TeamAccess(app(ProviderRegistry::class));
        $result = $access->search($user, $query);

        if ($persist && $threadId && $overrideQuery === null) {
            foreach ($access->connectionsForUser($user) as $connection) {
                $teamHits = array_values(array_filter($result['hits'], function ($hit) use ($connection) {
                    return isset($hit['team_id']) && (int) $hit['team_id'] === (int) $connection['team_id'];
                }));
                $teamError = null;
                foreach ($result['errors'] as $err) {
                    if ((int) $err['team_id'] === (int) $connection['team_id']) {
                        $teamError = $err['error'];
                        break;
                    }
                }
                WikiSearchCache::store(
                    (int) $conversation->id,
                    (int) $connection['team_id'],
                    $threadId,
                    $query,
                    $teamHits,
                    $teamError
                );
            }
        }

        return TeamAccess::scrubSecrets([
            'allowed' => true,
            'hits' => $result['hits'],
            'errors' => $result['errors'],
            'fingerprint' => WikiSearchCache::fingerprintHits($result['hits']),
            'query' => $query,
            'thread_id' => $threadId,
        ]);
    }

    /**
     * @param \App\Conversation $conversation
     * @return \App\Thread|null
     */
    public static function latestCustomerThread($conversation)
    {
        try {
            return $conversation->getLastThread([\App\Thread::TYPE_CUSTOMER]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
