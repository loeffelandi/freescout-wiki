<?php

namespace Modules\Wiki\Support;

/**
 * Instance-wide wiki settings: knowledge-base base URL and optional AI ask endpoint.
 */
class InstanceSettings
{
    const OPTION_BASE_URL = 'wiki.base_url';
    const OPTION_AI_ENDPOINT = 'wiki.ai_endpoint';
    const OPTION_AI_API_KEY = 'wiki.ai_api_key';
    const OPTION_AI_MODEL = 'wiki.ai_model';
    const OPTION_DRAFT_PUBLISH_POLICIES = 'wiki.draft_publish_policies';

    const DRAFT_POLICY_DRAFT = 'draft';
    const DRAFT_POLICY_PUBLISH = 'publish';
    const DRAFT_POLICY_CHOICE = 'choice';

    /**
     * @param string $policy
     * @return bool
     */
    public static function isValidDraftPolicy($policy)
    {
        return in_array((string) $policy, [
            self::DRAFT_POLICY_DRAFT,
            self::DRAFT_POLICY_PUBLISH,
            self::DRAFT_POLICY_CHOICE,
        ], true);
    }

    /**
     * Stored per-provider draft publish policy map (provider_id => draft|publish|choice).
     *
     * @return array<string, string>
     */
    public static function draftPublishPolicies()
    {
        $raw = class_exists('\Option') ? \Option::get(self::OPTION_DRAFT_PUBLISH_POLICIES, '') : '';
        if (is_array($raw)) {
            $decoded = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = [];
        }
        if (!is_array($decoded)) {
            return [];
        }
        $clean = [];
        foreach ($decoded as $providerId => $policy) {
            $id = strtolower(trim((string) $providerId));
            $val = trim((string) $policy);
            if ($id !== '' && self::isValidDraftPolicy($val)) {
                $clean[$id] = $val;
            }
        }

        return $clean;
    }

    /**
     * Effective draft publish policy for one provider.
     * Providers without unpublished draft support always resolve to 'publish'.
     *
     * @param string $providerId
     * @param object|null $provider KnowledgeProvider instance
     * @return string draft|publish|choice
     */
    public static function draftPublishPolicy($providerId, $provider = null)
    {
        if ($provider && method_exists($provider, 'supportsUnpublishedDraft') && !$provider->supportsUnpublishedDraft()) {
            return self::DRAFT_POLICY_PUBLISH;
        }
        $id = strtolower(trim((string) $providerId));
        $all = self::draftPublishPolicies();
        if ($id !== '' && isset($all[$id]) && self::isValidDraftPolicy($all[$id])) {
            return $all[$id];
        }

        return self::DRAFT_POLICY_CHOICE;
    }

    /**
     * Resolve whether a newly created ticket document must be published under the given policy.
     *
     * @param string $policy draft|publish|choice
     * @param bool $requestedPublish
     * @return bool
     */
    public static function resolvePublishFlag($policy, $requestedPublish)
    {
        if ($policy === self::DRAFT_POLICY_PUBLISH) {
            return true;
        }
        if ($policy === self::DRAFT_POLICY_DRAFT) {
            return false;
        }

        return (bool) $requestedPublish;
    }

    /**
     * Persist per-provider draft publish policies.
     *
     * @param array<string, string> $policies
     * @return void
     */
    public static function saveDraftPublishPolicies(array $policies)
    {
        $clean = [];
        foreach ($policies as $providerId => $policy) {
            $id = strtolower(trim((string) $providerId));
            $val = trim((string) $policy);
            if ($id !== '' && self::isValidDraftPolicy($val)) {
                $clean[$id] = $val;
            }
        }
        \Option::set(self::OPTION_DRAFT_PUBLISH_POLICIES, json_encode($clean));
    }

    /**
     * @return string
     */
    public static function baseUrl()
    {
        return trim((string) \Option::get(self::OPTION_BASE_URL, ''));
    }

    /**
     * OpenAI-compatible HTTPS base (e.g. https://api.openai.com/v1).
     *
     * @return string
     */
    public static function aiEndpoint()
    {
        return trim((string) \Option::get(self::OPTION_AI_ENDPOINT, ''));
    }

    /**
     * @return string
     */
    public static function aiModel()
    {
        return trim((string) \Option::get(self::OPTION_AI_MODEL, ''));
    }

    /**
     * Decrypted API key, or empty.
     *
     * @return string
     */
    public static function aiApiKey()
    {
        return self::decryptSecret((string) \Option::get(self::OPTION_AI_API_KEY, ''));
    }

    /**
     * True when a usable AI endpoint is configured (field shown in the sidebar).
     *
     * @return bool
     */
    public static function hasAiEndpoint()
    {
        $endpoint = self::aiEndpoint();

        return $endpoint !== '' && self::isValidAiEndpoint($endpoint);
    }

    /**
     * HTTPS URL suitable as OpenAI-compatible API base.
     *
     * @param string $url
     * @return bool
     */
    public static function isValidAiEndpoint($url)
    {
        return self::isValidBaseUrl($url);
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

    /**
     * Persist AI settings. Empty api key keeps the previous sealed value.
     *
     * @param string $endpoint
     * @param string $apiKey plaintext or blank to keep
     * @param string $model
     * @return true|string error code
     */
    public static function saveAi($endpoint, #[\SensitiveParameter] $apiKey, $model)
    {
        $endpoint = trim((string) $endpoint);
        $apiKey = trim((string) $apiKey);
        $model = trim((string) $model);

        if ($endpoint === '') {
            \Option::set(self::OPTION_AI_ENDPOINT, '');
            \Option::set(self::OPTION_AI_MODEL, '');
            // Keep key so restoring the endpoint does not force a re-entry; clear explicitly via wipe.
            return true;
        }
        if (!self::isValidAiEndpoint($endpoint)) {
            return 'invalid_ai_endpoint';
        }
        if ($model === '') {
            return 'missing_ai_model';
        }
        if ($apiKey === '') {
            $apiKey = self::aiApiKey();
        }
        if ($apiKey === '') {
            return 'missing_ai_key';
        }

        \Option::set(self::OPTION_AI_ENDPOINT, $endpoint);
        \Option::set(self::OPTION_AI_MODEL, $model);
        \Option::set(self::OPTION_AI_API_KEY, self::sealSecret($apiKey));

        return true;
    }

    /**
     * @param string $value
     * @return string
     */
    public static function sealSecret(#[\SensitiveParameter] $value)
    {
        if (class_exists('\Helper') && method_exists('\Helper', 'encrypt')) {
            return (string) \Helper::encrypt($value);
        }

        return (string) encrypt($value);
    }

    /**
     * @param string $stored
     * @return string
     */
    protected static function decryptSecret(#[\SensitiveParameter] $stored)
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
