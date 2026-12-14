<?php

namespace Modules\Wiki\Support;

/**
 * Provider, group and service-account key stored on the FreeScout team user.
 * The service account is never a FreeScout user or team member.
 */
class TeamConnection
{
    const META_KEY = 'wiki';

    /**
     * @param \App\User $team
     * @return array{provider:string,group_id:string,group_name:string,api_key:string}|null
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
        $groupId = isset($meta['group_id']) ? (string) $meta['group_id'] : '';
        $apiKey = self::decryptKey(isset($meta['api_key']) ? (string) $meta['api_key'] : '');
        if ($provider === '' || $groupId === '' || $apiKey === '') {
            return null;
        }

        return [
            'provider' => $provider,
            'group_id' => $groupId,
            'group_name' => isset($meta['group_name']) ? (string) $meta['group_name'] : '',
            'api_key' => $apiKey,
        ];
    }

    /**
     * @param \App\User $team
     * @param array{provider:string,group_id:string,group_name?:string,api_key:string} $data
     * @return true|string error code
     */
    public static function save($team, array $data)
    {
        $provider = isset($data['provider']) ? trim((string) $data['provider']) : '';
        $groupId = isset($data['group_id']) ? trim((string) $data['group_id']) : '';
        $groupName = isset($data['group_name']) ? trim((string) $data['group_name']) : '';
        $apiKey = isset($data['api_key']) ? trim((string) $data['api_key']) : '';

        $existing = self::get($team);
        if ($apiKey === '' && $existing) {
            $apiKey = $existing['api_key'];
        }

        if ($provider === '' || $groupId === '' || $apiKey === '') {
            return 'incomplete';
        }

        $team->setMeta(self::META_KEY, [
            'provider' => $provider,
            'group_id' => $groupId,
            'group_name' => $groupName,
            'api_key' => encrypt($apiKey),
        ]);
        $team->save();

        return true;
    }

    /**
     * Public view of a connection without the API key.
     *
     * @param array|null $connection
     * @return array{provider:string,group_id:string,group_name:string,has_key:bool}|null
     */
    public static function publicView($connection)
    {
        if (!$connection) {
            return null;
        }

        return [
            'provider' => $connection['provider'],
            'group_id' => $connection['group_id'],
            'group_name' => $connection['group_name'],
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
