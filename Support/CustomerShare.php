<?php

namespace Modules\Wiki\Support;

/**
 * Customer-facing article shares: days validation and active/create resolution.
 */
class CustomerShare
{
    const DAYS_MIN = 1;
    const DAYS_MAX = 7;
    const DAYS_DEFAULT = 7;

    /**
     * @param mixed $days
     * @return int|string validated days or error code
     */
    public static function validateDays($days)
    {
        if ($days === null || $days === '') {
            return self::DAYS_DEFAULT;
        }
        if (is_string($days)) {
            $days = trim($days);
            if ($days === '' || !preg_match('/^-?\d+$/', $days)) {
                return 'invalid_days';
            }
        } elseif (is_float($days) || !is_int($days)) {
            if (!is_numeric($days) || (float) $days != (int) $days) {
                return 'invalid_days';
            }
        }
        $n = (int) $days;
        if ($n < self::DAYS_MIN || $n > self::DAYS_MAX) {
            return 'invalid_days';
        }

        return $n;
    }

    /**
     * True when URL path matches a known customer share path (Outline /s/... or Docmost /share/...).
     *
     * @param string $url
     * @return bool
     */
    public static function isShareUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return false;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);

        return (bool) preg_match('#/(?:s|share)/[A-Za-z0-9_-]+/?$#i', $path);
    }

    /**
     * True when an incoming customer share URL should replace a stored non-share document URL.
     *
     * @param string $existingUrl
     * @param string $incomingUrl
     * @return bool
     */
    public static function shouldUpgradeLinkUrl($existingUrl, $incomingUrl)
    {
        return self::isShareUrl($incomingUrl) && !self::isShareUrl($existingUrl);
    }

    /**
     * Reject collection / empty document ids.
     *
     * @param string $documentId
     * @param string|null $placeType optional collection|document
     * @return true|string error code
     */
    public static function assertDocument($documentId, $placeType = null)
    {
        $documentId = trim((string) $documentId);
        if ($documentId === '') {
            return 'missing_document';
        }
        if (strlen($documentId) > 64) {
            return 'invalid_document';
        }
        if ($placeType !== null && $placeType !== '' && $placeType !== 'document') {
            return 'collection_forbidden';
        }

        return true;
    }

    /**
     * Resolve share URL for a document: reuse active published share, or create after days validated.
     *
     * @param \Modules\Wiki\Knowledge\KnowledgeProvider $provider
     * @param string $baseUrl
     * @param string $apiKey
     * @param string $documentId
     * @param array{days?:int,create?:bool} $options create=false only looks up
     * @return array{ok:bool,url?:string,expires_at?:?string,created?:bool,allow_indexing?:bool,needs_create?:bool,error?:string}
     */
    public static function resolve($provider, $baseUrl, #[\SensitiveParameter] $apiKey, $documentId, array $options = [])
    {
        $assert = self::assertDocument($documentId);
        if ($assert !== true) {
            return ['ok' => false, 'error' => $assert];
        }

        if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
            return ['ok' => false, 'error' => 'invalid_base_url'];
        }

        if (!$provider->supportsCustomerLink()) {
            return ['ok' => false, 'error' => 'unsupported'];
        }

        $active = $provider->findActiveShare($baseUrl, $apiKey, $documentId);
        if (is_array($active) && isset($active['error'])) {
            return ['ok' => false, 'error' => (string) $active['error']];
        }
        if (is_array($active) && !empty($active['url'])) {
            $safeUrl = OutlineUrl::sanitizeStoredUrl($baseUrl, (string) $active['url']);
            if ($safeUrl === '') {
                return ['ok' => false, 'error' => 'invalid_share_url'];
            }

            return [
                'ok' => true,
                'url' => $safeUrl,
                'expires_at' => isset($active['expires_at']) ? $active['expires_at'] : null,
                'created' => false,
                'allow_indexing' => !empty($active['allow_indexing']),
                'needs_create' => false,
            ];
        }

        $wantCreate = !empty($options['create']);
        $canCreate = $provider->supportsCustomerLink()
            && (!method_exists($provider, 'canCreateShare') || $provider->canCreateShare($baseUrl, $apiKey, $documentId));
        $shareExpiry = !method_exists($provider, 'supportsShareExpiry') || $provider->supportsShareExpiry();

        if (!$wantCreate) {
            return [
                'ok' => true,
                'needs_create' => true,
                'created' => false,
                'can_create' => $canCreate,
                'share_expiry' => $shareExpiry,
            ];
        }

        if (!$canCreate) {
            return ['ok' => false, 'error' => 'share_forbidden'];
        }

        $linkOptions = [];
        if ($shareExpiry) {
            $days = self::validateDays(isset($options['days']) ? $options['days'] : self::DAYS_DEFAULT);
            if (!is_int($days)) {
                return ['ok' => false, 'error' => 'invalid_days'];
            }
            $linkOptions['days'] = $days;
        }

        $created = $provider->customerLink($baseUrl, $apiKey, $documentId, $linkOptions);
        if (isset($created['error'])) {
            return ['ok' => false, 'error' => (string) $created['error']];
        }

        $safeUrl = OutlineUrl::sanitizeStoredUrl($baseUrl, isset($created['url']) ? (string) $created['url'] : '');
        if ($safeUrl === '') {
            return ['ok' => false, 'error' => 'invalid_share_url'];
        }

        return [
            'ok' => true,
            'url' => $safeUrl,
            'expires_at' => isset($created['expires_at']) ? $created['expires_at'] : null,
            'created' => !empty($created['created']),
            'allow_indexing' => !empty($created['allow_indexing']),
            'needs_create' => false,
            'share_expiry' => $shareExpiry,
        ];
    }

    /**
     * Whether a share URL appears in HTML/text body.
     *
     * @param string $body
     * @param string $url
     * @return bool
     */
    public static function bodyContainsUrl($body, $url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return false;
        }

        return strpos((string) $body, $url) !== false;
    }
}
