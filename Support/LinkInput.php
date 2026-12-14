<?php

namespace Modules\Wiki\Support;

/**
 * Validates ticket link payloads before they are stored.
 */
class LinkInput
{
    /**
     * @param string $providerId
     * @param string $documentId
     * @param string $title
     * @param string $url
     * @param string $baseUrl
     * @param array<string, mixed> $knownProviders
     * @return array{provider:string,document_id:string,title:string,url:string}|string error code
     */
    public static function normalize($providerId, $documentId, $title, $url, $baseUrl, array $knownProviders)
    {
        $providerId = trim((string) $providerId);
        $documentId = trim((string) $documentId);
        $title = trim((string) $title);
        if ($providerId === '' || !array_key_exists($providerId, $knownProviders)) {
            return 'unknown_provider';
        }
        if ($documentId === '' || strlen($documentId) > 64) {
            return 'invalid_document';
        }
        if (function_exists('mb_strlen') && mb_strlen($title, 'UTF-8') > 255) {
            $title = mb_substr($title, 0, 255, 'UTF-8');
        } elseif (strlen($title) > 255) {
            $title = substr($title, 0, 255);
        }

        return [
            'provider' => $providerId,
            'document_id' => $documentId,
            'title' => $title,
            'url' => OutlineUrl::sanitizeStoredUrl($baseUrl, $url),
        ];
    }

    /**
     * Normalize optional collection name to at most 255 characters (or null when empty).
     *
     * @param mixed $collection
     * @return string|null
     */
    public static function normalizeCollection($collection)
    {
        if ($collection === null) {
            return null;
        }
        $clean = trim((string) $collection);
        if ($clean === '') {
            return null;
        }
        if (function_exists('mb_strlen') && mb_strlen($clean, 'UTF-8') > 255) {
            return (string) mb_substr($clean, 0, 255, 'UTF-8');
        }
        if (strlen($clean) > 255) {
            return substr($clean, 0, 255);
        }

        return $clean;
    }
}
