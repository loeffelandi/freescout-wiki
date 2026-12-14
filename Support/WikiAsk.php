<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Knowledge\HttpTransport;

/**
 * Optional "ask the wiki" flow: rewrite question → fulltext search → answer from hits only.
 * Never calls the FreeScout AiIntegration module.
 */
class WikiAsk
{
    const MAX_PREFILL = 800;
    const MAX_HIT_CHARS = 1200;
    const MAX_HITS_FOR_PROMPT = 8;
    const HTTP_TIMEOUT = 45;

    /**
     * Prefill from the latest customer mail body (stripped), else subject.
     *
     * @param string $subject
     * @param string $bodyHtmlOrText
     * @return string
     */
    public static function prefillQuestion($subject, $bodyHtmlOrText)
    {
        $body = SearchQuery::stripBody((string) $bodyHtmlOrText);
        if ($body === '') {
            return SearchQuery::cleanSubject((string) $subject);
        }
        if (function_exists('mb_substr')) {
            return (string) mb_substr($body, 0, self::MAX_PREFILL, 'UTF-8');
        }

        return substr($body, 0, self::MAX_PREFILL);
    }

    /**
     * Run search-term rewrite + answer. Search is done by the caller with the returned query.
     *
     * @param string $question
     * @param array<int, array{id?:string,title?:string,snippet?:string,collection?:string,provider?:string}> $hits
     * @param HttpTransport $http
     * @param string $endpoint
     * @param string $apiKey
     * @param string $model
     * @return array{ok:bool,search_query?:string,answer?:string,sources?:array,error?:string,empty?:bool}
     */
    public static function answer(
        $question,
        array $hits,
        HttpTransport $http,
        $endpoint,
        #[\SensitiveParameter] $apiKey,
        $model
    ) {
        $question = trim((string) $question);
        if ($question === '') {
            return ['ok' => false, 'error' => 'missing_question'];
        }
        if (!InstanceSettings::isValidAiEndpoint($endpoint)) {
            return ['ok' => false, 'error' => 'invalid_ai_endpoint'];
        }
        $model = trim((string) $model);
        if ($model === '' || trim((string) $apiKey) === '') {
            return ['ok' => false, 'error' => 'ai_incomplete'];
        }

        $searchQuery = self::rewriteQuery($http, $endpoint, $apiKey, $model, $question);
        if (isset($searchQuery['error'])) {
            return ['ok' => false, 'error' => (string) $searchQuery['error']];
        }
        $query = (string) $searchQuery['query'];

        if (!$hits) {
            return [
                'ok' => true,
                'search_query' => $query,
                'answer' => self::nothingFoundMessage(),
                'sources' => [],
                'empty' => true,
            ];
        }

        $completion = self::completeAnswer($http, $endpoint, $apiKey, $model, $question, $hits);
        if (isset($completion['error'])) {
            return [
                'ok' => false,
                'search_query' => $query,
                'error' => (string) $completion['error'],
            ];
        }

        return [
            'ok' => true,
            'search_query' => $query,
            'answer' => (string) $completion['answer'],
            'sources' => self::sourceList($hits),
            'empty' => false,
        ];
    }

    /**
     * Only rewrite the agent question into short fulltext terms (no answer yet).
     *
     * @param HttpTransport $http
     * @param string $endpoint
     * @param string $apiKey
     * @param string $model
     * @param string $question
     * @return array{query?:string,error?:string}
     */
    public static function rewriteQuery(
        HttpTransport $http,
        $endpoint,
        #[\SensitiveParameter] $apiKey,
        $model,
        $question
    ) {
        $system = 'You turn a support agent question into a short fulltext search query. '
            .'Reply with only a few keywords or a short phrase. No punctuation beyond spaces. '
            .'Do not answer the question.';
        $text = self::chat($http, $endpoint, $apiKey, $model, $system, $question);
        if (isset($text['error'])) {
            return ['error' => $text['error']];
        }
        $query = trim(preg_replace('/\s+/u', ' ', (string) $text['content']));
        $query = trim($query, " \t\n\r\0\x0B\"'`");
        if ($query === '') {
            $query = trim(preg_replace('/\s+/u', ' ', $question));
        }
        $words = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($words) && count($words) > SearchQuery::MAX_WORDS) {
            $query = implode(' ', array_slice($words, 0, SearchQuery::MAX_WORDS));
        }

        return ['query' => $query];
    }

    /**
     * @param HttpTransport $http
     * @param string $endpoint
     * @param string $apiKey
     * @param string $model
     * @param string $question
     * @param array $hits
     * @return array{answer?:string,error?:string}
     */
    public static function completeAnswer(
        HttpTransport $http,
        $endpoint,
        #[\SensitiveParameter] $apiKey,
        $model,
        $question,
        array $hits
    ) {
        $context = self::hitContext($hits);
        $system = 'You answer using only the provided wiki excerpts. '
            .'If they do not contain the answer, say that nothing relevant was found. '
            .'Do not invent documents or facts outside the excerpts. '
            .'Write a concise answer in the same language as the question. '
            .'At the end list the source titles you used, each on its own line prefixed with "- ".';
        $user = "Question:\n".$question."\n\nWiki excerpts:\n".$context;
        $text = self::chat($http, $endpoint, $apiKey, $model, $system, $user);
        if (isset($text['error'])) {
            return ['error' => $text['error']];
        }
        $answer = trim((string) $text['content']);
        if ($answer === '') {
            return ['error' => 'empty_answer'];
        }

        return ['answer' => $answer];
    }

    /**
     * @param array $hits
     * @return array<int, array{id:string,title:string,provider:string,team_id:int,collection:?string,url:string}>
     */
    public static function sourceList(array $hits)
    {
        $out = [];
        $seen = [];
        foreach (array_slice($hits, 0, self::MAX_HITS_FOR_PROMPT) as $hit) {
            $id = isset($hit['id']) ? (string) $hit['id'] : '';
            $provider = isset($hit['provider']) ? (string) $hit['provider'] : 'outline';
            $key = $provider.':'.$id;
            if ($id === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = [
                'id' => $id,
                'title' => isset($hit['title']) ? (string) $hit['title'] : $id,
                'provider' => $provider,
                'team_id' => isset($hit['team_id']) ? (int) $hit['team_id'] : 0,
                'collection' => isset($hit['collection']) ? $hit['collection'] : null,
                'url' => isset($hit['url']) ? (string) $hit['url'] : '',
            ];
        }

        return $out;
    }

    /**
     * @return string
     */
    public static function nothingFoundMessage()
    {
        if (function_exists('__')) {
            return __('No relevant wiki articles were found for this question.');
        }

        return 'No relevant wiki articles were found for this question.';
    }

    /**
     * HTML note body: answer text (escaped) plus optional source deep-links.
     *
     * @param string $answer
     * @param array $sources
     * @return string
     */
    public static function noteHtml($answer, array $sources = [])
    {
        $esc = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $parts = ['<p>'.nl2br($esc(trim((string) $answer)), false).'</p>'];
        if ($sources) {
            $sourcesLabel = function_exists('__') ? __('Sources') : 'Sources';
            $parts[] = '<p><strong>'.$esc($sourcesLabel).'</strong></p><ul>';
            foreach ($sources as $src) {
                $title = isset($src['title']) ? (string) $src['title'] : '';
                $id = isset($src['id']) ? (string) $src['id'] : '';
                $provider = isset($src['provider']) ? (string) $src['provider'] : 'outline';
                $teamId = isset($src['team_id']) ? (int) $src['team_id'] : 0;
                if ($title === '') {
                    $title = $id;
                }
                if ($id !== '') {
                    $href = OutlineUrl::noteHref($provider, $teamId, $id);
                    $parts[] = '<li><a href="'.$esc($href).'">'.$esc($title).'</a></li>';
                } else {
                    $parts[] = '<li>'.$esc($title).'</li>';
                }
            }
            $parts[] = '</ul>';
        }

        return implode('', $parts);
    }

    /**
     * @param array $hits
     * @return string
     */
    protected static function hitContext(array $hits)
    {
        $blocks = [];
        foreach (array_slice($hits, 0, self::MAX_HITS_FOR_PROMPT) as $i => $hit) {
            $title = isset($hit['title']) ? (string) $hit['title'] : '';
            $snippet = isset($hit['snippet']) ? (string) $hit['snippet'] : '';
            $snippet = trim(html_entity_decode(strip_tags($snippet), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (function_exists('mb_substr')) {
                $snippet = (string) mb_substr($snippet, 0, self::MAX_HIT_CHARS, 'UTF-8');
            } else {
                $snippet = substr($snippet, 0, self::MAX_HIT_CHARS);
            }
            $n = $i + 1;
            $blocks[] = '['.$n.'] '.$title."\n".$snippet;
        }

        return implode("\n\n", $blocks);
    }

    /**
     * @param HttpTransport $http
     * @param string $endpoint
     * @param string $apiKey
     * @param string $model
     * @param string $system
     * @param string $user
     * @return array{content?:string,error?:string}
     */
    protected static function chat(
        HttpTransport $http,
        $endpoint,
        #[\SensitiveParameter] $apiKey,
        $model,
        $system,
        $user
    ) {
        $url = self::chatCompletionsUrl($endpoint);
        $body = [
            'model' => $model,
            'temperature' => 0,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if ($http instanceof \Modules\Wiki\Knowledge\CurlHttpTransport) {
            $response = self::postJsonLong($url, $apiKey, $body);
        } else {
            $response = $http->postJson($url, $apiKey, $body);
        }

        if (!empty($response['error'])) {
            return ['error' => 'ai_unreachable'];
        }
        $status = (int) ($response['status'] ?? 0);
        if ($status < 200 || $status >= 300) {
            return ['error' => 'ai_http_'.$status];
        }
        $data = $response['body'];
        if (!is_array($data)) {
            return ['error' => 'ai_bad_response'];
        }
        $content = '';
        if (isset($data['choices'][0]['message']['content'])) {
            $content = (string) $data['choices'][0]['message']['content'];
        } elseif (isset($data['choices'][0]['text'])) {
            $content = (string) $data['choices'][0]['text'];
        }
        if (trim($content) === '') {
            return ['error' => 'empty_answer'];
        }

        return ['content' => $content];
    }

    /**
     * @param string $endpoint
     * @return string
     */
    public static function chatCompletionsUrl($endpoint)
    {
        $endpoint = rtrim(trim((string) $endpoint), '/');
        if (preg_match('#/chat/completions$#i', $endpoint)) {
            return $endpoint;
        }

        return $endpoint.'/chat/completions';
    }

    /**
     * Longer timeout for model calls (CurlHttpTransport defaults to 10s).
     *
     * @param string $url
     * @param string $apiKey
     * @param array $body
     * @return array{status:int, body:array|null, raw:string, error:?string}
     */
    protected static function postJsonLong($url, #[\SensitiveParameter] $apiKey, array $body)
    {
        $url = trim((string) $url);
        if (!preg_match('#^https://#i', $url)) {
            return ['status' => 0, 'body' => null, 'raw' => '', 'error' => 'https_required'];
        }
        $payload = json_encode($body);
        if ($payload === false) {
            return ['status' => 0, 'body' => null, 'raw' => '', 'error' => 'json_encode_failed'];
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 0, 'body' => null, 'raw' => '', 'error' => 'curl_init_failed'];
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer '.$apiKey,
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => self::HTTP_TIMEOUT,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        if ($raw === false) {
            return [
                'status' => $status,
                'body' => null,
                'raw' => '',
                'error' => $curlError !== '' ? $curlError : 'curl_exec_failed',
            ];
        }
        $decoded = json_decode($raw, true);

        return [
            'status' => $status,
            'body' => is_array($decoded) ? $decoded : null,
            'raw' => (string) $raw,
            'error' => null,
        ];
    }
}
