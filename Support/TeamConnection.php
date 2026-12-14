<?php

namespace Modules\Wiki\Support;

/**
 * Named provider config + service-account key on the FreeScout team user.
 */
class TeamConnection
{
    const META_KEY = 'wiki';

    /**
     * @param \App\User $team
     * @return array{provider_config_id:string,provider:string,base_url:string,api_key:string,draft_mode:string,draft_place_type:string,draft_place_id:string,settings_rev:string}|null
     */
    public static function get($team)
    {
        if (!$team) {
            return null;
        }
        $meta = $team->getMeta(self::META_KEY);
        if (!is_array($meta)) {
            return null;
        }

        $apiKey = self::decryptKey(isset($meta['api_key']) ? (string) $meta['api_key'] : '');
        if ($apiKey === '') {
            return null;
        }

        $configId = isset($meta['provider_config_id']) ? trim((string) $meta['provider_config_id']) : '';
        $config = $configId !== '' ? ProviderConfigs::get($configId) : null;

        // Legacy fallback: type-only team meta + global base URL (pre named providers).
        if (!$config) {
            $legacyType = isset($meta['provider']) ? strtolower(trim((string) $meta['provider'])) : '';
            $legacyUrl = InstanceSettings::baseUrl();
            if ($legacyType === '' || $legacyUrl === '' || !InstanceSettings::isValidBaseUrl($legacyUrl)) {
                return null;
            }
            $config = [
                'id' => '',
                'label' => $legacyType,
                'type' => $legacyType,
                'base_url' => rtrim($legacyUrl, '/'),
            ];
            $configId = '';
        }

        $mode = isset($meta['draft_mode']) ? (string) $meta['draft_mode'] : '';
        $placeType = isset($meta['draft_place_type']) ? (string) $meta['draft_place_type'] : '';
        $placeId = isset($meta['draft_place_id']) ? (string) $meta['draft_place_id'] : '';
        $publishPolicy = isset($meta['draft_publish_policy']) ? (string) $meta['draft_publish_policy'] : '';
        if (!InstanceSettings::isValidDraftPolicy($publishPolicy)) {
            $publishPolicy = InstanceSettings::draftPublishPolicy((string) $config['type']);
        }

        return [
            'provider_config_id' => $configId !== '' ? $configId : (string) $config['id'],
            'provider' => (string) $config['type'],
            'base_url' => (string) $config['base_url'],
            'api_key' => $apiKey,
            'draft_mode' => DraftPlacement::isValidMode($mode) ? $mode : '',
            'draft_place_type' => $placeType,
            'draft_place_id' => $placeId,
            'draft_publish_policy' => $publishPolicy,
            'settings_rev' => isset($meta['settings_rev']) ? (string) $meta['settings_rev'] : '',
        ];
    }

    /**
     * @param \App\User $team
     * @param array{provider_config_id?:string,provider?:string,api_key?:string,draft_mode?:string,draft_place_type?:string,draft_place_id?:string} $data
     * @return true|string error code
     */
    public static function save($team, array $data)
    {
        $configId = isset($data['provider_config_id'])
            ? trim((string) $data['provider_config_id'])
            : (isset($data['provider']) ? trim((string) $data['provider']) : '');
        $apiKey = isset($data['api_key']) ? trim((string) $data['api_key']) : '';

        $existing = self::get($team);
        if ($apiKey === '' && $existing) {
            $apiKey = $existing['api_key'];
        }

        if ($configId === '' || $apiKey === '') {
            return 'incomplete';
        }
        if (InstanceSettings::looksLikeUrl($apiKey)) {
            return 'key_looks_like_url';
        }

        $config = ProviderConfigs::get($configId);
        if (!$config) {
            return 'unknown_provider_config';
        }

        $modeIn = array_key_exists('draft_mode', $data)
            ? (string) $data['draft_mode']
            : ($existing ? (string) $existing['draft_mode'] : '');
        $placeTypeIn = array_key_exists('draft_place_type', $data)
            ? (string) $data['draft_place_type']
            : ($existing ? (string) $existing['draft_place_type'] : '');
        $placeIdIn = array_key_exists('draft_place_id', $data)
            ? (string) $data['draft_place_id']
            : ($existing ? (string) $existing['draft_place_id'] : '');
        $policyIn = array_key_exists('draft_publish_policy', $data)
            ? (string) $data['draft_publish_policy']
            : ($existing ? (string) $existing['draft_publish_policy'] : '');
        if (!InstanceSettings::isValidDraftPolicy($policyIn)) {
            $policyIn = InstanceSettings::DRAFT_POLICY_CHOICE;
        }

        $draftMeta = [
            'draft_mode' => '',
            'draft_place_type' => '',
            'draft_place_id' => '',
            'draft_publish_policy' => $policyIn,
        ];
        if (trim($modeIn) !== '') {
            $normalized = DraftPlacement::normalize($modeIn, $placeTypeIn, $placeIdIn);
            if (!is_array($normalized)) {
                return $normalized;
            }
            $draftMeta = [
                'draft_mode' => $normalized['mode'],
                'draft_place_type' => $normalized['place_type'],
                'draft_place_id' => $normalized['place_id'],
                'draft_publish_policy' => $policyIn,
            ];
        }

        $team->setMeta(self::META_KEY, array_merge([
            'provider_config_id' => $configId,
            'provider' => $config['type'],
            'api_key' => self::sealKey($apiKey),
            'settings_rev' => (string) microtime(true),
        ], $draftMeta));
        $team->save();

        return true;
    }

    /**
     * Remove wiki connection meta from a team.
     *
     * @param \App\User $team
     * @return bool
     */
    public static function clear($team)
    {
        if (!$team || !method_exists($team, 'setMeta')) {
            return false;
        }
        $team->setMeta(self::META_KEY, []);
        if (method_exists($team, 'save')) {
            $team->save();
        }

        return true;
    }

    /**
     * Public view of a connection without the API key.
     *
     * @param array|null $connection
     * @return array{provider_config_id:string,provider:string,base_url:string,has_key:bool,draft_mode:string,draft_place_type:string,draft_place_id:string}|null
     */
    public static function publicView($connection)
    {
        if (!$connection) {
            return null;
        }

        return [
            'provider_config_id' => isset($connection['provider_config_id']) ? (string) $connection['provider_config_id'] : '',
            'provider' => $connection['provider'],
            'base_url' => isset($connection['base_url']) ? (string) $connection['base_url'] : '',
            'has_key' => $connection['api_key'] !== '',
            'draft_mode' => isset($connection['draft_mode']) ? (string) $connection['draft_mode'] : '',
            'draft_place_type' => isset($connection['draft_place_type']) ? (string) $connection['draft_place_type'] : '',
            'draft_place_id' => isset($connection['draft_place_id']) ? (string) $connection['draft_place_id'] : '',
            'draft_publish_policy' => isset($connection['draft_publish_policy']) ? (string) $connection['draft_publish_policy'] : '',
        ];
    }

    /**
     * @param string $apiKey
     * @return string
     */
    protected static function sealKey(#[\SensitiveParameter] $apiKey)
    {
        if (class_exists('\Helper') && method_exists('\Helper', 'encrypt')) {
            return (string) \Helper::encrypt($apiKey);
        }

        return (string) encrypt($apiKey);
    }

    /**
     * Decrypt or return empty. Never fall back to the stored raw value.
     *
     * @param string $stored
     * @return string
     */
    protected static function decryptKey(#[\SensitiveParameter] $stored)
    {
        if ($stored === '') {
            return '';
        }
        try {
            if (class_exists('\Helper') && method_exists('\Helper', 'decrypt')) {
                $value = \Helper::decrypt($stored, null, false, false);
            } else {
                $value = decrypt($stored);
            }
        } catch (\Throwable $e) {
            return '';
        }
        if (!is_string($value) || $value === '') {
            return '';
        }

        return $value;
    }
}
