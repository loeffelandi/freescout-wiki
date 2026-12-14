<?php

namespace Modules\Wiki\Support;

/**
 * Provider + service-account key on the FreeScout team user.
 * Outline access is whatever that key can see; no FreeScout group mapping.
 */
class TeamConnection
{
    const META_KEY = 'wiki';

    /**
     * @param \App\User $team
     * @return array{provider:string,api_key:string}|null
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
        $provider = isset($meta['provider']) ? (string) $meta['provider'] : '';
        $apiKey = self::decryptKey(isset($meta['api_key']) ? (string) $meta['api_key'] : '');
        if ($provider === '' || $apiKey === '') {
            return null;
        }

        return [
            'provider' => $provider,
            'api_key' => $apiKey,
        ];
    }

    /**
     * @param \App\User $team
     * @param array{provider:string,api_key:string} $data
     * @return true|string error code
     */
    public static function save($team, array $data)
    {
        $provider = isset($data['provider']) ? trim((string) $data['provider']) : '';
        $apiKey = isset($data['api_key']) ? trim((string) $data['api_key']) : '';

        $existing = self::get($team);
        if ($apiKey === '' && $existing) {
            $apiKey = $existing['api_key'];
        }

        if ($provider === '' || $apiKey === '') {
            return 'incomplete';
        }

        $team->setMeta(self::META_KEY, [
            'provider' => $provider,
            'api_key' => encrypt($apiKey),
        ]);
        $team->save();

        return true;
    }

    /**
     * Public view of a connection without the API key.
     *
     * @param array|null $connection
     * @return array{provider:string,has_key:bool}|null
     */
    public static function publicView($connection)
    {
        if (!$connection) {
            return null;
        }

        return [
            'provider' => $connection['provider'],
            'has_key' => $connection['api_key'] !== '',
        ];
    }

    /**
     * @param string $stored
     * @return string
     */
    protected static function decryptKey($stored)
    {
        if ($stored === '') {
            return '';
        }
        try {
            return (string) decrypt($stored);
        } catch (\Throwable $e) {
            return (string) $stored;
        }
    }
}
