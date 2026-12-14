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
    const OPTION_AI_PROVIDER = 'wiki.ai_provider';
    const OPTION_AI_MODELS = 'wiki.ai_models';
    const OPTION_AI_SYSTEM_PROMPT = 'wiki.ai_system_prompt';
    const OPTION_DRAFT_PUBLISH_POLICIES = 'wiki.draft_publish_policies';

    const MAX_AI_SYSTEM_PROMPT = 4000;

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
     * Team policy, forced to publish when the provider cannot create unpublished drafts.
     *
     * @param array $connection
     * @param object|null $provider
     * @return string
     */
    public static function teamDraftPublishPolicy(array $connection, $provider = null)
    {
        if ($provider && method_exists($provider, 'supportsUnpublishedDraft') && !$provider->supportsUnpublishedDraft()) {
            return self::DRAFT_POLICY_PUBLISH;
        }
        $stored = isset($connection['draft_publish_policy']) ? (string) $connection['draft_publish_policy'] : '';
        if (self::isValidDraftPolicy($stored)) {
            return $stored;
        }

        return self::draftPublishPolicy(isset($connection['provider']) ? $connection['provider'] : '');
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
     * Selected AI provider preset id (openai, custom, …).
     *
     * @return string
     */
    public static function aiProvider()
    {
        $id = strtolower(trim((string) \Option::get(self::OPTION_AI_PROVIDER, '')));
        $presets = self::aiProviderPresets();
        if ($id !== '' && isset($presets[$id])) {
            return $id;
        }

        return self::detectAiProvider(self::aiEndpoint());
    }

    /**
     * Cached model ids from the last successful "Load models".
     *
     * @return array<int, string>
     */
    public static function aiModels()
    {
        $raw = class_exists('\Option') ? \Option::get(self::OPTION_AI_MODELS, '') : '';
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
        $out = [];
        foreach ($decoded as $model) {
            $model = trim((string) $model);
            if ($model !== '') {
                $out[] = $model;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @return string
     */
    public static function defaultAiSystemPrompt()
    {
        return 'Answer clearly, accurately, and concisely using only the provided wiki excerpts. Structure the answer with short paragraphs, headings, or bullet lists where helpful.';
    }

    /**
     * Custom system prompt configured for Wiki ask (empty when unset).
     *
     * @return string
     */
    public static function aiSystemPrompt()
    {
        $raw = class_exists('\Option') ? (string) \Option::get(self::OPTION_AI_SYSTEM_PROMPT, '') : '';
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return (string) mb_substr($raw, 0, self::MAX_AI_SYSTEM_PROMPT, 'UTF-8');
        }

        return substr($raw, 0, self::MAX_AI_SYSTEM_PROMPT);
    }

    /**
     * @return string
     */
    public static function effectiveAiSystemPrompt()
    {
        $custom = self::aiSystemPrompt();

        return $custom !== '' ? $custom : self::defaultAiSystemPrompt();
    }

    /**
     * @param string $prompt
     * @return string normalized stored value
     */
    public static function saveAiSystemPrompt($prompt)
    {
        $prompt = trim((string) $prompt);
        if (function_exists('mb_substr')) {
            $prompt = (string) mb_substr($prompt, 0, self::MAX_AI_SYSTEM_PROMPT, 'UTF-8');
        } else {
            $prompt = substr($prompt, 0, self::MAX_AI_SYSTEM_PROMPT);
        }
        if ($prompt === trim(self::defaultAiSystemPrompt())) {
            $prompt = '';
        }
        if (class_exists('\Option')) {
            \Option::set(self::OPTION_AI_SYSTEM_PROMPT, $prompt);
        }

        return $prompt;
    }

    /**
     * @param array<int, string> $models
     * @return void
     */
    public static function saveAiModels(array $models)
    {
        $clean = [];
        foreach ($models as $model) {
            $model = trim((string) $model);
            if ($model !== '') {
                $clean[] = $model;
            }
        }
        \Option::set(self::OPTION_AI_MODELS, json_encode(array_values(array_unique($clean))));
    }

    /**
     * OpenAI-compatible HTTPS presets (Wiki ask never calls FreeScout AiIntegration).
     *
     * @return array<string, array{name:string,base_url:string}>
     */
    public static function aiProviderPresets()
    {
        return [
            'openai' => ['name' => 'OpenAI', 'base_url' => 'https://api.openai.com/v1'],
            'gemini' => ['name' => 'Gemini (Google AI Studio)', 'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai'],
            'deepseek' => ['name' => 'DeepSeek', 'base_url' => 'https://api.deepseek.com'],
            'xai' => ['name' => 'xAI', 'base_url' => 'https://api.x.ai/v1'],
            'mistral' => ['name' => 'Mistral AI', 'base_url' => 'https://api.mistral.ai/v1'],
            'groq' => ['name' => 'Groq', 'base_url' => 'https://api.groq.com/openai/v1'],
            'perplexity' => ['name' => 'Perplexity', 'base_url' => 'https://api.perplexity.ai'],
            'together' => ['name' => 'Together AI', 'base_url' => 'https://api.together.xyz/v1'],
            'fireworks' => ['name' => 'Fireworks AI', 'base_url' => 'https://api.fireworks.ai/inference/v1'],
            'openrouter' => ['name' => 'OpenRouter', 'base_url' => 'https://openrouter.ai/api/v1'],
            'custom' => ['name' => 'Custom (OpenAI-compatible)', 'base_url' => ''],
        ];
    }

    /**
     * @param string $endpoint
     * @return string
     */
    public static function detectAiProvider($endpoint)
    {
        $endpoint = rtrim(trim((string) $endpoint), '/');
        if ($endpoint === '') {
            return 'custom';
        }
        foreach (self::aiProviderPresets() as $id => $preset) {
            if ($id === 'custom') {
                continue;
            }
            $base = rtrim((string) $preset['base_url'], '/');
            if ($base !== '' && strcasecmp($base, $endpoint) === 0) {
                return $id;
            }
        }

        return 'custom';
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
     * Normalize an AI endpoint URL for comparison (lowercase scheme/host, no trailing slash).
     *
     * @param string $url
     * @return string
     */
    public static function normalizeAiEndpoint($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return rtrim(strtolower($url), '/');
        }
        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';
        $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        return $scheme.'://'.$host.$port.$path.$query;
    }

    /**
     * True when two non-empty AI endpoint URLs refer to the same normalized endpoint.
     *
     * @param string $a
     * @param string $b
     * @return bool
     */
    public static function sameAiEndpoint($a, $b)
    {
        $na = self::normalizeAiEndpoint($a);
        $nb = self::normalizeAiEndpoint($b);

        return $na !== '' && $nb !== '' && $na === $nb;
    }

    /**
     * Resolve an AI API key for a target endpoint. Blank/masked inputs only reuse
     * the stored key when the requested endpoint matches the stored AI endpoint.
     *
     * @param string $endpoint
     * @param string $providedKey
     * @param string|null $storedEndpoint
     * @param string|null $storedKey
     * @return string
     */
    public static function resolveAiKeyForEndpoint(
        $endpoint,
        #[\SensitiveParameter] $providedKey,
        $storedEndpoint = null,
        #[\SensitiveParameter] $storedKey = null
    ) {
        $key = trim((string) $providedKey);
        if ($key !== '' && !preg_match('#^\*+$#', $key)) {
            return $key;
        }
        $savedEndpoint = $storedEndpoint !== null ? (string) $storedEndpoint : self::aiEndpoint();
        if (self::sameAiEndpoint($endpoint, $savedEndpoint)) {
            return $storedKey !== null ? (string) $storedKey : self::aiApiKey();
        }

        return '';
    }

    /**
     * Safely normalize wiki.ai_model input before casting to string (PHP 8.5 safe).
     *
     * @param mixed $raw
     * @return string
     */
    public static function normalizeAiModelInput($raw)
    {
        if (is_array($raw)) {
            $raw = reset($raw);
        }

        return trim((string) $raw);
    }

    /**
     * Sync incoming settings array to the authoritative stored AI options so
     * FreeScout's SettingsController never persists rejected AI values and never
     * wipes existing valid values when validation fails.
     *
     * @param array $incoming
     * @param array{endpoint:string,model:string,provider:string}|null $authoritative
     * @return array
     */
    public static function reconcileAiIncoming(array $incoming, $authoritative = null)
    {
        if (is_array($authoritative)) {
            $incoming[self::OPTION_AI_ENDPOINT] = (string) ($authoritative['endpoint'] ?? '');
            $incoming[self::OPTION_AI_MODEL] = (string) ($authoritative['model'] ?? '');
            $incoming[self::OPTION_AI_PROVIDER] = (string) ($authoritative['provider'] ?? 'custom');

            return $incoming;
        }
        $incoming[self::OPTION_AI_ENDPOINT] = self::aiEndpoint();
        $incoming[self::OPTION_AI_MODEL] = self::aiModel();
        $incoming[self::OPTION_AI_PROVIDER] = self::aiProvider();

        return $incoming;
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
    public static function saveAi($endpoint, #[\SensitiveParameter] $apiKey, $model, $provider = '')
    {
        $endpoint = trim((string) $endpoint);
        $apiKey = trim((string) $apiKey);
        $model = trim((string) $model);
        $provider = strtolower(trim((string) $provider));
        $presets = self::aiProviderPresets();
        if ($provider === '' || !isset($presets[$provider])) {
            $provider = self::detectAiProvider($endpoint);
        }

        if ($endpoint === '') {
            \Option::set(self::OPTION_AI_ENDPOINT, '');
            \Option::set(self::OPTION_AI_MODEL, '');
            \Option::set(self::OPTION_AI_PROVIDER, 'custom');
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
        \Option::set(self::OPTION_AI_PROVIDER, $provider);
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
