<?php

namespace Modules\Wiki\Support;

/**
 * Instance-wide wiki settings: base URL and admin key for groups.list only.
 */
class InstanceSettings
{
    const OPTION_BASE_URL = 'wiki.base_url';
    const OPTION_ADMIN_KEY = 'wiki.admin_api_key';

    /**
     * @return string
     */
    public static function baseUrl()
    {
        return trim((string) \Option::get(self::OPTION_BASE_URL, ''));
    }

    /**
     * @return string
     */
    public static function adminApiKey()
    {
        $raw = \Option::get(self::OPTION_ADMIN_KEY, '');
        if ($raw === null || $raw === '') {
            return '';
        }
        try {
            return (string) decrypt($raw);
        } catch (\Throwable $e) {
            // Stored unencrypted in older saves or empty placeholders.
            return (string) $raw;
        }
    }

    /**
     * @param string $baseUrl
     * @param string $adminApiKey empty keeps the previous key
     * @return void
     */
    public static function save($baseUrl, $adminApiKey)
    {
        \Option::set(self::OPTION_BASE_URL, trim((string) $baseUrl));
        $key = (string) $adminApiKey;
        if ($key !== '') {
            \Option::set(self::OPTION_ADMIN_KEY, encrypt($key));
        }
    }

    /**
     * @return bool
     */
    public static function hasAdminKey()
    {
        return self::adminApiKey() !== '';
    }
}
