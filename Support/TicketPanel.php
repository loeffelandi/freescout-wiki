<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Entities\WikiSearchCache;
use Modules\Wiki\Knowledge\ProviderRegistry;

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

        $emptyReason = null;
        if (!$connections) {
            $emptyReason = 'no_team';
        } elseif (!$hits && !$errors) {
            $emptyReason = 'no_hits';
        }

        return [
            'allowed' => true,
            'thread_id' => $threadId,
            'query' => $query,
            'hits' => $hits,
            'errors' => $errors,
            'links' => $links,
            'empty_reason' => $emptyReason,
            'fingerprint' => WikiSearchCache::fingerprintHits($hits),
        ];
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

        $baseUrl = InstanceSettings::baseUrl();
        $thread = self::latestCustomerThread($conversation);
        $threadId = $thread ? (int) $thread->id : 0;
        $query = $overrideQuery !== null ? trim((string) $overrideQuery) : '';
        if ($query === '' && $thread) {
            $query = SearchQuery::fromMail((string) $conversation->subject, (string) $thread->body);
        }

        $access = new TeamAccess(app(ProviderRegistry::class));
        $result = $access->search($user, $baseUrl, $query);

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
