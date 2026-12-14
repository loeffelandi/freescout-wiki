<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Ticket-side customer share: resolve team connections and call CustomerShare.
 */
class CustomerShareAction
{
    /**
     * @param \App\User $user
     * @param int $teamId
     * @param string $providerId
     * @param string $documentId
     * @param array{days?:int,create?:bool,place_type?:string} $options
     * @return array
     */
    public static function run($user, $teamId, $providerId, $documentId, array $options = [])
    {
        $assert = CustomerShare::assertDocument(
            $documentId,
            isset($options['place_type']) ? $options['place_type'] : 'document'
        );
        if ($assert !== true) {
            return ['ok' => false, 'error' => $assert];
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $access = new TeamAccess($registry);
        $providerName = trim((string) $providerId);
        if ($providerName !== '') {
            $connections = $access->readConnections($user, $teamId, $providerName);
        } else {
            $preferred = [];
            $rest = [];
            foreach ($access->connectionsForUser($user) as $row) {
                if ((int) $teamId > 0 && (int) $row['team_id'] === (int) $teamId) {
                    $preferred[] = $row;
                } else {
                    $rest[] = $row;
                }
            }
            $connections = array_merge($preferred, $rest);
        }

        if (!$connections) {
            return ['ok' => false, 'error' => 'no_access'];
        }

        return self::resolveForConnections($registry, $connections, '', $documentId, $options);
    }

    /**
     * Try matching team connections in priority order.
     *
     * @param ProviderRegistry $registry
     * @param array<int, array{team_id:int,provider:string,api_key:string,base_url?:string}> $connections
     * @param string $fallbackBaseUrl unused when rows carry base_url
     * @param string $documentId
     * @param array{days?:int,create?:bool,place_type?:string} $options
     * @return array
     */
    public static function resolveForConnections(ProviderRegistry $registry, array $connections, $fallbackBaseUrl, $documentId, array $options = [])
    {
        if (!$connections) {
            return ['ok' => false, 'error' => 'no_access'];
        }

        $needsCreate = null;
        $lastError = ['ok' => false, 'error' => 'no_access'];

        foreach ($connections as $row) {
            $providerName = isset($row['provider']) ? (string) $row['provider'] : '';
            $provider = $registry->get($providerName);
            if (!$provider) {
                $lastError = ['ok' => false, 'error' => 'unknown_provider'];
                continue;
            }

            $baseUrl = !empty($row['base_url']) ? (string) $row['base_url'] : (string) $fallbackBaseUrl;
            if ($baseUrl === '' || !InstanceSettings::isValidBaseUrl($baseUrl)) {
                $lastError = ['ok' => false, 'error' => 'invalid_base_url'];
                continue;
            }

            $result = CustomerShare::resolve($provider, $baseUrl, (string) $row['api_key'], $documentId, $options);
            $result['provider'] = $providerName;
            $result['team_id'] = (int) $row['team_id'];
            $result['document_id'] = (string) $documentId;
            if (!array_key_exists('can_create', $result)) {
                $result['can_create'] = $provider->supportsCustomerLink();
            }

            if (!empty($result['ok'])) {
                if (!empty($result['url'])) {
                    return $result;
                }
                if (!empty($result['needs_create'])) {
                    if ($needsCreate === null || (empty($needsCreate['can_create']) && !empty($result['can_create']))) {
                        $needsCreate = $result;
                    }
                }
                continue;
            }

            $lastError = $result;
        }

        if ($needsCreate !== null) {
            return $needsCreate;
        }

        return $lastError;
    }
}
