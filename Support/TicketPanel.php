<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Entities\WikiSearchCache;
use Modules\Wiki\Entities\WikiShareSend;
use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Assembles sidebar data for one agent and ticket.
 */
class TicketPanel
{
    /**
     * @param \App\User $user
     * @param \App\Conversation $conversation
     * @return array
     */
    public static function payload($user, $conversation)
    {
        $askEnabled = InstanceSettings::hasAiEndpoint();
        $empty = [
            'allowed' => false,
            'thread_id' => 0,
            'query' => '',
            'hits' => [],
            'errors' => [],
            'links' => [],
            'drafts' => [],
            'shares_sent' => [],
            'base_urls' => [],
            'ask_enabled' => $askEnabled,
            'ask_prefill' => '',
            'ask_ticket_question' => '',
            'ask_history' => [],
            'empty_reason' => 'forbidden',
            'fingerprint' => '',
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
        $connections = $access->connectionsForTicket($user, $conversation);
        $teamIds = [];
        $mailboxIds = [];
        foreach ($connections as $c) {
            if ((int) ($c['team_id'] ?? 0) > 0) {
                $teamIds[] = (int) $c['team_id'];
            }
            if ((int) ($c['mailbox_id'] ?? 0) > 0) {
                $mailboxIds[] = (int) $c['mailbox_id'];
            }
        }

        $hits = [];
        $errors = [];
        $query = '';
        if ($threadId && ($teamIds || $mailboxIds)) {
            $rows = WikiSearchCache::forConnections((int) $conversation->id, $threadId, $teamIds, $mailboxIds);
            $seen = [];
            foreach ($rows as $row) {
                if ($query === '') {
                    $query = (string) $row->query;
                }
                if ($row->error) {
                    $errors[] = [
                        'team_id' => (int) $row->team_id,
                        'mailbox_id' => (int) ($row->mailbox_id ?? 0),
                        'error' => (string) $row->error,
                    ];
                }
                foreach ($row->hits() as $hit) {
                    $configKey = TeamAccess::dedupeConfigKey([
                        'provider_config_id' => isset($hit['provider_config_id']) ? $hit['provider_config_id'] : '',
                        'provider' => isset($hit['provider']) ? $hit['provider'] : '',
                        'base_url' => isset($hit['base_url']) ? $hit['base_url'] : '',
                    ]);
                    $key = $configKey.':'.(isset($hit['id']) ? $hit['id'] : '');
                    if ($key === ':' || substr($key, -1) === ':') {
                        continue;
                    }
                    $mailboxId = isset($hit['mailbox_id']) ? (int) $hit['mailbox_id'] : (int) ($row->mailbox_id ?? 0);
                    if (!isset($hit['mailbox_id'])) {
                        $hit['mailbox_id'] = $mailboxId;
                    }
                    if (!isset($hit['team_id'])) {
                        $hit['team_id'] = (int) $row->team_id;
                    }
                    if (isset($seen[$key])) {
                        if ($mailboxId > 0 && (int) ($hits[$seen[$key]]['mailbox_id'] ?? 0) === 0) {
                            $hits[$seen[$key]] = $hit;
                        }
                        continue;
                    }
                    $seen[$key] = count($hits);
                    $hits[] = $hit;
                }
            }
            $hits = array_values($hits);
        }

        $links = [];
        foreach (WikiLink::forConversation((int) $conversation->id) as $link) {
            $links[] = [
                'id' => (int) $link->id,
                'provider' => (string) $link->provider,
                'document_id' => (string) $link->document_id,
                'title' => (string) $link->title,
                'collection' => $link->collection,
                'url' => (string) $link->url,
            ];
        }

        $drafts = self::draftCapabilities($user, $connections, $conversation);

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
            $emptyReason = 'no_connection';
        } elseif (!$hits && !$errors) {
            $emptyReason = 'no_hits';
        }

        $askTicketQuestion = '';
        if ($askEnabled) {
            $askTicketQuestion = WikiAsk::ticketQuestion(
                (string) $conversation->subject,
                $thread ? (string) ($thread->body ?: '') : ''
            );
        }

        $askHistory = ($askEnabled && $connections)
            ? WikiAskCacheStore::historyForScope(
                (int) $conversation->id,
                WikiAskCacheStore::scopeHashForConnections($connections)
            )
            : [];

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
            'ask_prefill' => '',
            'ask_ticket_question' => $askTicketQuestion,
            'ask_history' => $askHistory,
        ];
    }

    /**
     * Draft placement capability per connection (team or mailbox).
     *
     * @param \App\User $user
     * @param array|null $connections
     * @param mixed|null $conversation
     * @return array
     */
    public static function draftCapabilities($user, ?array $connections = null, $conversation = null)
    {
        $access = new TeamAccess(app(ProviderRegistry::class));
        if ($connections === null) {
            $connections = $conversation
                ? $access->connectionsForTicket($user, $conversation)
                : $access->connectionsForUser($user);
        }
        $registry = app(ProviderRegistry::class);
        $out = [];
        foreach ($connections as $row) {
            $full = self::fullConnection($row);
            if (!$full) {
                continue;
            }
            $provider = $registry->get($full['provider']);
            if (!$provider) {
                continue;
            }
            $baseUrl = isset($full['base_url']) ? (string) $full['base_url'] : (isset($row['base_url']) ? (string) $row['base_url'] : '');
            $mailboxId = (int) ($row['mailbox_id'] ?? 0);
            $cacheKey = 'wiki.draftcap.'.(int) $row['team_id'].'.m'.$mailboxId.'.'
                .(isset($full['settings_rev']) ? (string) $full['settings_rev'] : '').'.'
                .md5($baseUrl.'|'.$full['draft_mode'].'|'.$full['draft_place_type'].'|'.$full['draft_place_id'].'|'.$full['provider']);
            if (class_exists('\Cache')) {
                $cached = \Cache::get($cacheKey);
                if (is_array($cached) && array_key_exists('can_create', $cached)) {
                    $out[] = $cached;
                    continue;
                }
            }
            $cap = DraftPlacement::capability(array_merge($full, [
                'team_id' => (int) $row['team_id'],
                'mailbox_id' => $mailboxId,
                'team_name' => (string) $row['team_name'],
            ]), $provider, $baseUrl);
            $public = [
                'team_id' => (int) $cap['team_id'],
                'mailbox_id' => $mailboxId,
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
     * Re-run search for ticket connections (background refresh or manual query).
     *
     * @param \App\User $user
     * @param \App\Conversation $conversation
     * @param string|null $overrideQuery
     * @param bool $persist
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
        $connections = $access->connectionsForTicket($user, $conversation);
        $result = $access->searchConnections($connections, $query);

        if ($persist && $threadId && $overrideQuery === null) {
            foreach ($connections as $connection) {
                $teamId = (int) ($connection['team_id'] ?? 0);
                $mailboxId = (int) ($connection['mailbox_id'] ?? 0);
                $connHits = array_values(array_filter($result['hits'], function ($hit) use ($teamId, $mailboxId) {
                    return (int) ($hit['team_id'] ?? 0) === $teamId
                        && (int) ($hit['mailbox_id'] ?? 0) === $mailboxId;
                }));
                $connError = null;
                foreach ($result['errors'] as $err) {
                    if ((int) ($err['team_id'] ?? 0) === $teamId
                        && (int) ($err['mailbox_id'] ?? 0) === $mailboxId) {
                        $connError = $err['error'];
                        break;
                    }
                }
                WikiSearchCache::store(
                    (int) $conversation->id,
                    $teamId,
                    $threadId,
                    $query,
                    $connHits,
                    $connError,
                    $mailboxId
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

    /**
     * Resolve full connection meta for a ticket connection row.
     *
     * @param array $row
     * @return array|null
     */
    public static function fullConnection(array $row)
    {
        $mailboxId = (int) ($row['mailbox_id'] ?? 0);
        if ($mailboxId > 0) {
            $mailbox = MailboxConnection::find($mailboxId);

            return $mailbox ? MailboxConnection::get($mailbox) : null;
        }
        $teamId = (int) ($row['team_id'] ?? 0);
        if ($teamId <= 0 || !class_exists('\Team')) {
            return null;
        }
        $team = \Team::findTeam($teamId);

        return $team ? TeamConnection::get($team) : null;
    }
}
