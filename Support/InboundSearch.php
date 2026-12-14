<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiSearchCache;
use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Runs fulltext search when a customer mail is stored.
 */
class InboundSearch
{
    /**
     * @param \App\Conversation $conversation
     * @param \App\Thread $thread
     * @return void
     */
    public static function handle($conversation, $thread)
    {
        if (!$conversation || !$thread || empty($thread->id)) {
            return;
        }
        if ((int) $thread->type !== \App\Thread::TYPE_CUSTOMER) {
            return;
        }

        $body = (string) ($thread->body ?: '');
        $query = SearchQuery::fromMail((string) $conversation->subject, $body);
        if ($query === '') {
            return;
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $mailbox = $conversation->mailbox;

        foreach (self::connectionsForInbound($mailbox) as $row) {
            $connection = $row['connection'];
            $teamId = (int) $row['team_id'];
            $mailboxId = (int) $row['mailbox_id'];
            $baseUrl = isset($connection['base_url']) ? (string) $connection['base_url'] : '';
            if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
                continue;
            }
            if (WikiSearchCache::alreadySearched((int) $conversation->id, $teamId, (int) $thread->id, $mailboxId)) {
                continue;
            }
            $provider = $registry->get($connection['provider']);
            if (!$provider) {
                WikiSearchCache::store(
                    (int) $conversation->id,
                    $teamId,
                    (int) $thread->id,
                    $query,
                    [],
                    'unknown_provider',
                    $mailboxId
                );
                continue;
            }
            $result = $provider->search($baseUrl, $connection['api_key'], $query);
            $hits = [];
            foreach ($result['hits'] as $hit) {
                $hit['provider'] = $connection['provider'];
                $hit['provider_config_id'] = isset($connection['provider_config_id']) ? (string) $connection['provider_config_id'] : '';
                $hit['team_id'] = $teamId;
                $hit['mailbox_id'] = $mailboxId;
                $hit['base_url'] = $baseUrl;
                $hits[] = $hit;
            }
            WikiSearchCache::store(
                (int) $conversation->id,
                $teamId,
                (int) $thread->id,
                $query,
                $hits,
                !empty($result['error']) ? (string) $result['error'] : null,
                $mailboxId
            );
        }
    }

    /**
     * Team connections whose members may see this mailbox, plus the mailbox connection itself.
     *
     * @param \App\Mailbox|null $mailbox
     * @return array<int, array{team_id:int,mailbox_id:int,connection:array}>
     */
    public static function connectionsForInbound($mailbox)
    {
        $out = [];
        if ($mailbox && !empty($mailbox->id)) {
            $mboxConn = MailboxConnection::get($mailbox);
            if ($mboxConn) {
                $out[] = [
                    'team_id' => 0,
                    'mailbox_id' => (int) $mailbox->id,
                    'connection' => $mboxConn,
                ];
            }
        }
        foreach (self::teamsForMailbox($mailbox) as $team) {
            $connection = TeamConnection::get($team);
            if (!$connection) {
                continue;
            }
            $out[] = [
                'team_id' => (int) $team->id,
                'mailbox_id' => 0,
                'connection' => $connection,
            ];
        }

        return $out;
    }

    /**
     * Teams with a wiki connection whose members may see this mailbox.
     *
     * @param \App\Mailbox|null $mailbox
     * @return array
     */
    public static function teamsForMailbox($mailbox)
    {
        if (!$mailbox || !TeamAccess::teamsAvailable() || !method_exists('\Team', 'getTeams')) {
            return [];
        }
        $matched = [];
        foreach (\Team::getTeams() as $team) {
            if (!TeamConnection::get($team)) {
                continue;
            }
            $memberIds = \Team::getMemberIds($team);
            foreach ($memberIds as $memberId) {
                if ($mailbox->userHasAccess((int) $memberId)) {
                    $matched[] = $team;
                    break;
                }
            }
        }

        return $matched;
    }
}
