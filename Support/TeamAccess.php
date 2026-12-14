<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Knowledge\KnowledgeProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Resolves service-account keys from team membership and optional mailbox attachment.
 */
class TeamAccess
{
    /** @var ProviderRegistry */
    protected $registry;

    /** @var callable */
    protected $teamsForUser;

    /** @var callable */
    protected $connectionForTeam;

    /** @var callable|null function(conversation): mailbox|null */
    protected $mailboxForConversation;

    /** @var callable|null function(mailbox): connection|null */
    protected $connectionForMailbox;

    /** @var bool */
    protected $usesDefaultTeamsLoader;

    /**
     * @param ProviderRegistry $registry
     * @param callable|null $teamsForUser function(userId): list of team objects with ->id
     * @param callable|null $connectionForTeam function(team): connection array|null
     * @param callable|null $mailboxForConversation function(conversation): mailbox|null
     * @param callable|null $connectionForMailbox function(mailbox): connection array|null
     */
    public function __construct(
        ProviderRegistry $registry,
        $teamsForUser = null,
        $connectionForTeam = null,
        $mailboxForConversation = null,
        $connectionForMailbox = null
    ) {
        $this->registry = $registry;
        $this->usesDefaultTeamsLoader = $teamsForUser === null;
        $this->teamsForUser = $teamsForUser ?: [self::class, 'defaultTeamsForUser'];
        $this->connectionForTeam = $connectionForTeam ?: function ($team) {
            return TeamConnection::get($team);
        };
        $this->mailboxForConversation = $mailboxForConversation;
        $this->connectionForMailbox = $connectionForMailbox ?: function ($mailbox) {
            return MailboxConnection::get($mailbox);
        };
    }

    /**
     * True when FreeScout Teams module is active and the Team class exists.
     *
     * @return bool
     */
    public static function teamsAvailable()
    {
        if (!class_exists('\Team')) {
            return false;
        }
        if (class_exists('\Module') && method_exists('\Module', 'isActive')) {
            return (bool) \Module::isActive('teams');
        }

        return true;
    }

    /**
     * Connections the agent may use from team membership only.
     *
     * @param mixed $user
     * @return array<int, array{team_id:int,mailbox_id:int,team_name:string,provider:string,provider_config_id:string,base_url:string,api_key:string}>
     */
    public function connectionsForUser($user)
    {
        if (!$user || empty($user->id)) {
            return [];
        }
        if ($this->usesDefaultTeamsLoader && !self::teamsAvailable()) {
            return [];
        }
        $teams = call_user_func($this->teamsForUser, (int) $user->id);
        if (!is_array($teams) && !($teams instanceof \Traversable)) {
            return [];
        }

        $out = [];
        foreach ($teams as $team) {
            $connection = call_user_func($this->connectionForTeam, $team);
            if (!$connection) {
                continue;
            }
            $out[] = self::normalizeConnectionRow($connection, [
                'team_id' => (int) $team->id,
                'mailbox_id' => 0,
                'team_name' => isset($team->first_name) ? (string) $team->first_name : (string) $team->id,
            ]);
        }

        return $out;
    }

    /**
     * Team connections plus the ticket mailbox connection when present and allowed.
     * Mailbox connection is listed first so search/read prefer it on duplicates.
     *
     * @param mixed $user
     * @param mixed $conversation
     * @return array<int, array{team_id:int,mailbox_id:int,team_name:string,provider:string,provider_config_id:string,base_url:string,api_key:string}>
     */
    public function connectionsForTicket($user, $conversation)
    {
        $teams = $this->connectionsForUser($user);
        $mailboxRow = $this->mailboxConnectionForTicket($user, $conversation);
        if (!$mailboxRow) {
            return $teams;
        }

        return array_merge([$mailboxRow], $teams);
    }

    /**
     * @param mixed $user
     * @param mixed $conversation
     * @return array|null
     */
    public function mailboxConnectionForTicket($user, $conversation)
    {
        if (!$user || !$conversation) {
            return null;
        }
        $mailbox = $this->resolveMailbox($conversation);
        if (!$mailbox || empty($mailbox->id)) {
            return null;
        }
        if (!$this->userCanSeeMailbox($user, $mailbox, $conversation)) {
            return null;
        }
        $connection = call_user_func($this->connectionForMailbox, $mailbox);
        if (!$connection) {
            return null;
        }

        return self::normalizeConnectionRow($connection, [
            'team_id' => 0,
            'mailbox_id' => (int) $mailbox->id,
            'team_name' => isset($mailbox->name) ? (string) $mailbox->name : (string) $mailbox->id,
        ]);
    }

    /**
     * Search across connections. One failed key does not blank the others.
     * Dedup key is provider_config_id + document id; mailbox hits win.
     *
     * @param array $connections
     * @param string $query
     * @return array{hits: array, errors: array}
     */
    public function searchConnections(#[\SensitiveParameter] array $connections, $query)
    {
        $hits = [];
        $errors = [];
        $seen = [];

        foreach ($connections as $connection) {
            $baseUrl = (string) $connection['base_url'];
            $label = [
                'team_id' => (int) ($connection['team_id'] ?? 0),
                'mailbox_id' => (int) ($connection['mailbox_id'] ?? 0),
                'team_name' => (string) ($connection['team_name'] ?? ''),
            ];
            if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
                $errors[] = array_merge($label, ['error' => 'invalid_base_url']);
                continue;
            }
            $provider = $this->registry->get($connection['provider']);
            if (!$provider instanceof KnowledgeProvider) {
                $errors[] = array_merge($label, ['error' => 'unknown_provider']);
                continue;
            }
            $result = $provider->search($baseUrl, $connection['api_key'], $query);
            if (!empty($result['error'])) {
                $errors[] = array_merge($label, ['error' => (string) $result['error']]);
            }
            $configKey = self::dedupeConfigKey($connection);
            foreach ($result['hits'] as $hit) {
                $key = $configKey.':'.$hit['id'];
                $hit['team_id'] = $label['team_id'];
                $hit['mailbox_id'] = $label['mailbox_id'];
                $hit['provider'] = $connection['provider'];
                $hit['provider_config_id'] = isset($connection['provider_config_id']) ? (string) $connection['provider_config_id'] : '';
                $hit['base_url'] = $baseUrl;
                if (isset($seen[$key])) {
                    // Mailbox wins over an earlier team hit for the same config+doc.
                    if ($label['mailbox_id'] > 0 && (int) ($hits[$seen[$key]]['mailbox_id'] ?? 0) === 0) {
                        $hits[$seen[$key]] = $hit;
                    }
                    continue;
                }
                $seen[$key] = count($hits);
                $hits[] = $hit;
            }
        }

        return [
            'hits' => array_values($hits),
            'errors' => $errors,
        ];
    }

    /**
     * Search across every team connection of the user.
     *
     * @param mixed $user
     * @param string $query
     * @param string|null $unusedBaseUrl kept for call-site compatibility; ignored
     * @return array{hits: array, errors: array}
     */
    public function search($user, $unusedBaseUrl, $query = null)
    {
        if ($query === null) {
            $query = (string) $unusedBaseUrl;
        } else {
            $query = (string) $query;
        }

        return $this->searchConnections($this->connectionsForUser($user), $query);
    }

    /**
     * @param mixed $user
     * @param mixed $conversation
     * @param string $query
     * @return array{hits: array, errors: array}
     */
    public function searchForTicket($user, $conversation, $query)
    {
        return $this->searchConnections($this->connectionsForTicket($user, $conversation), (string) $query);
    }

    /**
     * Connections for one provider type. Preferred team/mailbox id is tried first.
     * When $connections is null, uses team connections for the user only.
     *
     * @param mixed $user
     * @param int $teamId
     * @param string $providerId
     * @param int $mailboxId
     * @param array|null $connections
     * @return array
     */
    public function readConnections($user, $teamId, $providerId, $mailboxId = 0, #[\SensitiveParameter] $connections = null)
    {
        $list = $connections !== null ? $connections : $this->connectionsForUser($user);
        $preferred = [];
        $rest = [];
        foreach ($list as $connection) {
            if ($connection['provider'] !== $providerId) {
                continue;
            }
            $isPreferredMailbox = (int) $mailboxId > 0
                && (int) ($connection['mailbox_id'] ?? 0) === (int) $mailboxId;
            $isPreferredTeam = (int) $teamId > 0
                && (int) ($connection['team_id'] ?? 0) === (int) $teamId;
            if ($isPreferredMailbox || $isPreferredTeam) {
                $preferred[] = $connection;
            } else {
                $rest[] = $connection;
            }
        }

        // Mailbox preferred rows before team preferred when both match somehow.
        usort($preferred, function ($a, $b) {
            return ((int) ($b['mailbox_id'] ?? 0) > 0 ? 1 : 0) - ((int) ($a['mailbox_id'] ?? 0) > 0 ? 1 : 0);
        });

        return array_merge($preferred, $rest);
    }

    /**
     * Read with the first pre-ordered connection key that the provider accepts.
     *
     * @param array $connections
     * @param string $baseUrl
     * @param KnowledgeProvider $provider
     * @param string $documentId
     * @return array
     */
    public function readFirstFromConnections(
        #[\SensitiveParameter] array $connections,
        $baseUrl,
        KnowledgeProvider $provider,
        $documentId
    ) {
        $last = ['error' => 'no_access'];
        foreach ($connections as $connection) {
            $url = !empty($connection['base_url']) ? (string) $connection['base_url'] : (string) $baseUrl;
            if (!InstanceSettings::isValidBaseUrl($url)) {
                $last = ['error' => 'invalid_base_url'];
                continue;
            }
            $result = $provider->read($url, $connection['api_key'], $documentId);
            if (!isset($result['error'])) {
                $result['team_id'] = (int) ($connection['team_id'] ?? 0);
                $result['mailbox_id'] = (int) ($connection['mailbox_id'] ?? 0);
                $result['base_url'] = $url;

                return $result;
            }
            $last = $result;
        }

        return $last;
    }

    /**
     * Read with the first connection key that the provider accepts.
     *
     * @param mixed $user
     * @param string $baseUrl
     * @param KnowledgeProvider $provider
     * @param int $teamId
     * @param string $providerId
     * @param string $documentId
     * @param int $mailboxId
     * @param array|null $connections
     * @return array
     */
    public function readFirst(
        $user,
        $baseUrl,
        KnowledgeProvider $provider,
        $teamId,
        $providerId,
        $documentId,
        $mailboxId = 0,
        #[\SensitiveParameter] $connections = null
    ) {
        return $this->readFirstFromConnections(
            $this->readConnections($user, $teamId, $providerId, $mailboxId, $connections),
            $baseUrl,
            $provider,
            $documentId
        );
    }

    /**
     * Strip secrets before any payload reaches the browser.
     *
     * @param array $payload
     * @return array
     */
    public static function scrubSecrets(array $payload)
    {
        $forbidden = ['api_key', 'admin_api_key', 'Authorization', 'authorization'];
        $out = [];
        foreach ($payload as $key => $value) {
            if (in_array((string) $key, $forbidden, true)) {
                continue;
            }
            if (is_array($value)) {
                $out[$key] = self::scrubSecrets($value);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /**
     * @param int $userId
     * @return array
     */
    public static function defaultTeamsForUser($userId)
    {
        if (!self::teamsAvailable() || !method_exists('\Team', 'getTeams')) {
            return [];
        }
        $matched = [];
        foreach (\Team::getTeams() as $team) {
            if (\Team::isTeamMember((int) $team->id, (int) $userId)) {
                $matched[] = $team;
            }
        }

        return $matched;
    }

    /**
     * @param array $connection
     * @param array{team_id:int,mailbox_id:int,team_name:string} $ids
     * @return array
     */
    protected static function normalizeConnectionRow(#[\SensitiveParameter] array $connection, array $ids)
    {
        return [
            'team_id' => (int) $ids['team_id'],
            'mailbox_id' => (int) $ids['mailbox_id'],
            'team_name' => (string) $ids['team_name'],
            'provider' => (string) $connection['provider'],
            'provider_config_id' => isset($connection['provider_config_id']) ? (string) $connection['provider_config_id'] : '',
            'base_url' => isset($connection['base_url']) ? (string) $connection['base_url'] : '',
            'api_key' => $connection['api_key'],
        ];
    }

    /**
     * @param array $connection
     * @return string
     */
    public static function dedupeConfigKey(array $connection)
    {
        $configId = isset($connection['provider_config_id']) ? trim((string) $connection['provider_config_id']) : '';
        if ($configId !== '') {
            return $configId;
        }
        $provider = isset($connection['provider']) ? (string) $connection['provider'] : '';
        $base = isset($connection['base_url']) ? (string) $connection['base_url'] : '';

        return $provider.'|'.$base;
    }

    /**
     * @param mixed $conversation
     * @return mixed|null
     */
    protected function resolveMailbox($conversation)
    {
        if ($this->mailboxForConversation) {
            return call_user_func($this->mailboxForConversation, $conversation);
        }
        if (is_object($conversation) && isset($conversation->mailbox)) {
            return $conversation->mailbox;
        }
        if (is_object($conversation) && method_exists($conversation, 'mailbox')) {
            try {
                return $conversation->mailbox;
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    /**
     * @param mixed $user
     * @param mixed $mailbox
     * @param mixed $conversation
     * @return bool
     */
    protected function userCanSeeMailbox($user, $mailbox, $conversation)
    {
        if (is_object($conversation) && method_exists($conversation, 'userHasAccessToMailbox')) {
            return (bool) $conversation->userHasAccessToMailbox((int) $user->id);
        }
        if (is_object($mailbox) && method_exists($mailbox, 'userHasAccess')) {
            return (bool) $mailbox->userHasAccess((int) $user->id);
        }

        return true;
    }
}
