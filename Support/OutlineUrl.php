<?php

namespace Modules\Wiki\Support;

/**
 * Absolute Outline document URLs and FreeScout note deep-links.
 */
class OutlineUrl
{
    /**
     * Build an absolute Outline URL from base + relative/absolute path.
     *
     * @param string $baseUrl
     * @param string $pathOrUrl
     * @param string $documentId fallback when path empty
     * @return string
     */
    public static function absolute($baseUrl, $pathOrUrl, $documentId = '')
    {
        $pathOrUrl = trim((string) $pathOrUrl);
        $baseUrl = rtrim(trim((string) $baseUrl), '/');
        if ($pathOrUrl !== '' && preg_match('#^https://#i', $pathOrUrl) && self::sameOrigin($baseUrl, $pathOrUrl)) {
            return $pathOrUrl;
        }
        if ($pathOrUrl !== '' && self::isRelativePath($pathOrUrl)) {
            return $baseUrl.'/'.ltrim($pathOrUrl, '/');
        }
        $pathOrUrl = '';
        $documentId = trim((string) $documentId);
        if ($documentId === '' || $baseUrl === '') {
            return '';
        }

        return $baseUrl.'/doc/'.$documentId;
    }

    /**
     * Keep relative paths and https URLs on the wiki origin. Drop everything else.
     *
     * @param string $baseUrl
     * @param string $url
     * @return string
     */
    public static function sanitizeStoredUrl($baseUrl, $url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^https://#i', $url)) {
            return self::sameOrigin($baseUrl, $url) ? $url : '';
        }
        if (!self::isRelativePath($url)) {
            return '';
        }

        return $url;
    }

    /**
     * @param string $baseUrl
     * @param string $url
     * @return bool
     */
    public static function sameOrigin($baseUrl, $url)
    {
        $base = parse_url(trim((string) $baseUrl));
        $target = parse_url(trim((string) $url));
        if (!is_array($base) || !is_array($target)) {
            return false;
        }
        if (strtolower((string) ($base['scheme'] ?? '')) !== 'https') {
            return false;
        }
        if (strtolower((string) ($target['scheme'] ?? '')) !== 'https') {
            return false;
        }
        $baseHost = strtolower((string) ($base['host'] ?? ''));
        $targetHost = strtolower((string) ($target['host'] ?? ''));
        if ($baseHost === '' || $baseHost !== $targetHost) {
            return false;
        }
        $basePort = isset($base['port']) ? (int) $base['port'] : 443;
        $targetPort = isset($target['port']) ? (int) $target['port'] : 443;

        return $basePort === $targetPort;
    }

    /**
     * @param string $path
     * @return bool
     */
    protected static function isRelativePath($path)
    {
        if ($path === '' || strpos($path, '\\') !== false || strpos($path, '://') !== false) {
            return false;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) {
            return false;
        }
        if (strpos($path, '//') === 0) {
            return false;
        }

        return true;
    }

    /**
     * Hash link stored in FreeScout notes (survives HTMLPurifier a[href]).
     * Format: #wiki-doc/{provider}/{teamId}/{documentId}
     *
     * @param string $provider
     * @param int $teamId
     * @param string $documentId
     * @return string
     */
    public static function noteHref($provider, $teamId, $documentId)
    {
        return '#wiki-doc/'
            .rawurlencode((string) $provider).'/'
            .(int) $teamId.'/'
            .rawurlencode((string) $documentId);
    }

    /**
     * @param string $href
     * @return array{provider:string,team_id:int,document_id:string}|null
     */
    public static function parseNoteHref($href)
    {
        $href = (string) $href;
        if (!preg_match('~^#wiki-doc/([^/]+)/([0-9]+)/(.+)$~', $href, $m)) {
            return null;
        }

        return [
            'provider' => rawurldecode($m[1]),
            'team_id' => (int) $m[2],
            'document_id' => rawurldecode($m[3]),
        ];
    }
}
