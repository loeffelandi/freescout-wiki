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

        foreach (self::teamsForMailbox($mailbox) as $team) {
            $connection = TeamConnection::get($team);
            if (!$connection) {
                continue;
            }
            $baseUrl = isset($connection['base_url']) ? (string) $connection['base_url'] : '';
            if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
                continue;
            }
            if (WikiSearchCache::alreadySearched((int) $conversation->id, (int) $team->id, (int) $thread->id)) {
                continue;
            }
            $provider = $registry->get($connection['provider']);
            if (!$provider) {
                WikiSearchCache::store(
                    (int) $conversation->id,
                    (int) $team->id,
                    (int) $thread->id,
                    $query,
                    [],
                    'unknown_provider'
                );
                continue;
            }
            $result = $provider->search($baseUrl, $connection['api_key'], $query);
            $hits = [];
            foreach ($result['hits'] as $hit) {
                $hit['provider'] = $connection['provider'];
                $hit['team_id'] = (int) $team->id;
                $hits[] = $hit;
            }
            WikiSearchCache::store(
                (int) $conversation->id,
                (int) $team->id,
                (int) $thread->id,
                $query,
                $hits,
                !empty($result['error']) ? (string) $result['error'] : null
            );
        }
    }

    /**
     * Teams with a wiki connection whose members may see this mailbox.
     *
     * @param \App\Mailbox|null $mailbox
     * @return array
     */
    public static function teamsForMailbox($mailbox)
    {
        if (!$mailbox || !class_exists('\Team') || !method_exists('\Team', 'getTeams')) {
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
