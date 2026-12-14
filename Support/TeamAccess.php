<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Knowledge\KnowledgeProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Resolves service-account keys from the agent's FreeScout team membership.
 */
class TeamAccess
{
    /** @var ProviderRegistry */
    protected $registry;

    /** @var callable */
    protected $teamsForUser;

    /** @var callable */
    protected $connectionForTeam;

    /**
     * @param ProviderRegistry $registry
     * @param callable|null $teamsForUser function(userId): list of team objects with ->id
     * @param callable|null $connectionForTeam function(team): connection array|null
     */
    public function __construct(ProviderRegistry $registry, $teamsForUser = null, $connectionForTeam = null)
    {
        $this->registry = $registry;
        $this->teamsForUser = $teamsForUser ?: [self::class, 'defaultTeamsForUser'];
        $this->connectionForTeam = $connectionForTeam ?: function ($team) {
            return TeamConnection::get($team);
        };
    }

    /**
     * Connections the agent may use, one per membership with a complete save.
     *
     * @param mixed $user
     * @return array<int, array{team_id:int,team_name:string,provider:string,provider_config_id:string,base_url:string,api_key:string}>
     */
    public function connectionsForUser($user)
    {
        if (!$user || empty($user->id)) {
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
            $baseUrl = isset($connection['base_url']) ? (string) $connection['base_url'] : '';
            $out[] = [
                'team_id' => (int) $team->id,
                'team_name' => isset($team->first_name) ? (string) $team->first_name : (string) $team->id,
                'provider' => $connection['provider'],
                'provider_config_id' => isset($connection['provider_config_id']) ? (string) $connection['provider_config_id'] : '',
                'base_url' => $baseUrl,
                'api_key' => $connection['api_key'],
            ];
        }

        return $out;
    }

    /**
     * Search across every team connection. One failed key does not blank the others.
     * Each connection uses its own base_url from the named provider config.
     *
     * @param mixed $user
     * @param string $query
     * @param string|null $unusedBaseUrl kept for call-site compatibility; ignored
     * @return array{hits: array, errors: array<int, array{team_id:int,team_name:string,error:string}>}
     */
    public function search($user, $unusedBaseUrl, $query = null)
    {
        // Back-compat: older callers passed ($user, $baseUrl, $query).
        if ($query === null) {
            $query = (string) $unusedBaseUrl;
        } else {
            $query = (string) $query;
        }

        $hits = [];
        $errors = [];
        $seen = [];

        foreach ($this->connectionsForUser($user) as $connection) {
            $baseUrl = (string) $connection['base_url'];
            if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
                $errors[] = [
                    'team_id' => $connection['team_id'],
                    'team_name' => $connection['team_name'],
                    'error' => 'invalid_base_url',
                ];
                continue;
            }
            $provider = $this->registry->get($connection['provider']);
            if (!$provider instanceof KnowledgeProvider) {
                $errors[] = [
                    'team_id' => $connection['team_id'],
                    'team_name' => $connection['team_name'],
                    'error' => 'unknown_provider',
                ];
                continue;
            }
            $result = $provider->search($baseUrl, $connection['api_key'], $query);
            if (!empty($result['error'])) {
                $errors[] = [
                    'team_id' => $connection['team_id'],
                    'team_name' => $connection['team_name'],
                    'error' => (string) $result['error'],
                ];
            }
            foreach ($result['hits'] as $hit) {
                $key = $connection['provider'].':'.$hit['id'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $hit['team_id'] = $connection['team_id'];
                $hit['provider'] = $connection['provider'];
                $hit['base_url'] = $baseUrl;
                $hits[] = $hit;
            }
        }

        return [
            'hits' => $hits,
            'errors' => $errors,
        ];
    }

    /**
     * Team connections for one provider type. A positive team id is tried first.
     *
     * @param mixed $user
     * @param int $teamId
     * @param string $providerId
     * @return array<int, array{team_id:int,team_name:string,provider:string,provider_config_id:string,base_url:string,api_key:string}>
     */
    public function readConnections($user, $teamId, $providerId)
    {
        $preferred = [];
        $rest = [];
        foreach ($this->connectionsForUser($user) as $connection) {
            if ($connection['provider'] !== $providerId) {
                continue;
            }
            if ((int) $teamId > 0 && (int) $connection['team_id'] === (int) $teamId) {
                $preferred[] = $connection;
            } else {
                $rest[] = $connection;
            }
        }

        return array_merge($preferred, $rest);
    }

    /**
     * Read with the first team key that the provider accepts.
     *
     * @param mixed $user
     * @param string $baseUrl ignored when connections carry base_url; used as fallback
     * @param KnowledgeProvider $provider
     * @param int $teamId
     * @param string $providerId
     * @param string $documentId
     * @return array
     */
    public function readFirst($user, $baseUrl, KnowledgeProvider $provider, $teamId, $providerId, $documentId)
    {
        $last = ['error' => 'no_access'];
        foreach ($this->readConnections($user, $teamId, $providerId) as $connection) {
            $url = !empty($connection['base_url']) ? (string) $connection['base_url'] : (string) $baseUrl;
            if (!InstanceSettings::isValidBaseUrl($url)) {
                $last = ['error' => 'invalid_base_url'];
                continue;
            }
            $result = $provider->read($url, $connection['api_key'], $documentId);
            if (!isset($result['error'])) {
                return $result;
            }
            $last = $result;
        }

        return $last;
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
        if (!class_exists('\Team') || !method_exists('\Team', 'getTeams')) {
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
}
