<?php

namespace Modules\Wiki\Support;

/**
 * Instance-wide wiki settings: knowledge-base base URL.
 */
class InstanceSettings
{
    const OPTION_BASE_URL = 'wiki.base_url';

    /**
     * @return string
     */
    public static function baseUrl()
    {
        return trim((string) \Option::get(self::OPTION_BASE_URL, ''));
    }

    /**
     * True when the value looks like a URL instead of an API key.
     *
     * @param string $value
     * @return bool
     */
    public static function looksLikeUrl($value)
    {
        $value = trim((string) $value);

        return $value !== '' && (preg_match('#^https?://#i', $value) || strpos($value, '://') !== false);
    }

    /**
     * @param string $baseUrl
     * @return void
     */
    public static function save($baseUrl)
    {
        \Option::set(self::OPTION_BASE_URL, trim((string) $baseUrl));
    }
}
