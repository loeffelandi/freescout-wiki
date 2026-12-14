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
     * HTTPS URL with a host. Rejects http, javascript, and userinfo.
     *
     * @param string $url
     * @return bool
     */
    public static function isValidBaseUrl($url)
    {
        $url = trim((string) $url);
        if (!preg_match('#^https://#i', $url)) {
            return false;
        }
        if (preg_match('/[\s\x00-\x1f]/', $url)) {
            return false;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if (strtolower((string) $parts['scheme']) !== 'https') {
            return false;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @param string $baseUrl
     * @return void
     */
    public static function save($baseUrl)
    {
        $baseUrl = trim((string) $baseUrl);
        if (!self::isValidBaseUrl($baseUrl)) {
            return;
        }
        \Option::set(self::OPTION_BASE_URL, $baseUrl);
    }
}
