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
     * Build a standalone question payload from subject + latest customer mail.
     *
     * @param string $subject
     * @param string $bodyHtmlOrText
     * @return string
     */
    public static function ticketQuestion($subject, $bodyHtmlOrText)
    {
        $cleanSubject = SearchQuery::cleanSubject((string) $subject);
        $body = SearchQuery::stripBody((string) $bodyHtmlOrText);

        if ($cleanSubject !== '' && $body !== '') {
            $combined = stripos($body, $cleanSubject) === 0
                ? $body
                : $cleanSubject."\n\n".$body;
        } else {
            $combined = $body !== '' ? $body : $cleanSubject;
        }

        if ($combined === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return (string) mb_substr($combined, 0, self::MAX_PREFILL, 'UTF-8');
        }

        return substr($combined, 0, self::MAX_PREFILL);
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
        $model,
        $customSystemPrompt = ''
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
                'answer_html' => self::answerHtml(self::nothingFoundMessage()),
                'sources' => [],
                'empty' => true,
            ];
        }

        $completion = self::completeAnswer($http, $endpoint, $apiKey, $model, $question, $hits, $customSystemPrompt);
        if (isset($completion['error'])) {
            return [
                'ok' => false,
                'search_query' => $query,
                'error' => (string) $completion['error'],
            ];
        }

        $answer = (string) $completion['answer'];

        return [
            'ok' => true,
            'search_query' => $query,
            'answer' => $answer,
            'answer_html' => self::answerHtml($answer),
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
     * @param string $customSystemPrompt
     * @return array{answer?:string,error?:string}
     */
    public static function completeAnswer(
        HttpTransport $http,
        $endpoint,
        #[\SensitiveParameter] $apiKey,
        $model,
        $question,
        array $hits,
        $customSystemPrompt = ''
    ) {
        $context = self::hitContext($hits);
        $extraPrompt = trim((string) $customSystemPrompt);
        if ($extraPrompt === '') {
            $extraPrompt = InstanceSettings::effectiveAiSystemPrompt();
        }
        $system = 'You answer using only the provided wiki excerpts (numbered [1], [2], ...). '
            .'If they do not contain the answer, say that nothing relevant was found. '
            .'Do not invent documents or facts outside the excerpts. '
            .'Write in the same language as the question. '
            .'Format the answer in clean Markdown (short paragraphs, headings, or bullet lists where helpful). '
            .'Cite used excerpts inline like [1] or [2]. '
            .'Do not append a bibliography or source list at the end, because sources are shown separately.';
        if ($extraPrompt !== '') {
            $system .= "\n\nAdditional instructions:\n".$extraPrompt;
        }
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
     * @return array<int, array{id:string,title:string,provider:string,team_id:int,collection:?string,url:string,base_url:string,open_url:string}>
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
            $url = isset($hit['url']) ? (string) $hit['url'] : '';
            $baseUrl = isset($hit['base_url']) ? (string) $hit['base_url'] : '';
            $openUrl = $baseUrl !== '' ? OutlineUrl::absolute($baseUrl, $url, $id) : '';
            $out[] = [
                'id' => $id,
                'title' => isset($hit['title']) ? (string) $hit['title'] : $id,
                'provider' => $provider,
                'team_id' => isset($hit['team_id']) ? (int) $hit['team_id'] : 0,
                'mailbox_id' => isset($hit['mailbox_id']) ? (int) $hit['mailbox_id'] : 0,
                'collection' => isset($hit['collection']) ? $hit['collection'] : null,
                'url' => $url,
                'base_url' => $baseUrl,
                'open_url' => $openUrl,
            ];
        }

        return $out;
    }

    /**
     * Render Markdown AI answer into safe HTML for modal and internal notes.
     *
     * @param string $answer
     * @return string
     */
    public static function answerHtml($answer)
    {
        $answer = trim((string) $answer);
        if ($answer === '') {
            return '';
        }
        if (class_exists('\Parsedown')) {
            $parser = new \Parsedown();
            $parser->setSafeMode(true);
            $parser->setBreaksEnabled(true);
            $html = $parser->text($answer);
        } else {
            $html = '<p>'.nl2br(htmlspecialchars($answer, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false).'</p>';
        }
        if (class_exists('\Helper') && method_exists('\Helper', 'purifyHtml')) {
            $html = \Helper::purifyHtml($html);
        }

        return $html;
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
     * HTML note body: formatted answer plus source deep-links.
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
        $rendered = self::answerHtml($answer);
        $parts = $rendered !== '' ? [$rendered] : [];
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
     * OpenAI-compatible models list URL for an endpoint base.
     *
     * @param string $endpoint
     * @return string
     */
    public static function modelsUrl($endpoint)
    {
        $endpoint = rtrim(trim((string) $endpoint), '/');
        $endpoint = preg_replace('#/chat/completions$#i', '', $endpoint);
        $endpoint = rtrim((string) $endpoint, '/');
        if (preg_match('#/models$#i', $endpoint)) {
            return $endpoint;
        }

        return $endpoint.'/models';
    }

    /**
     * Fetch model ids from an OpenAI-compatible GET /models endpoint.
     *
     * @param HttpTransport $http
     * @param string $endpoint
     * @param string $apiKey
     * @return array{ok:true,models:array<int,string>}|array{ok:false,error:string}
     */
    public static function listModels(HttpTransport $http, $endpoint, #[\SensitiveParameter] $apiKey)
    {
        if (!InstanceSettings::isValidAiEndpoint($endpoint)) {
            return ['ok' => false, 'error' => 'invalid_ai_endpoint'];
        }
        $apiKey = trim((string) $apiKey);
        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'missing_ai_key'];
        }

        $url = self::modelsUrl($endpoint);
        if ($http instanceof \Modules\Wiki\Knowledge\CurlHttpTransport) {
            $response = self::getJsonLong($url, $apiKey);
        } else {
            $response = $http->requestJson('GET', $url, 'Bearer '.$apiKey, null);
        }
        if (!empty($response['error'])) {
            return ['ok' => false, 'error' => 'ai_unreachable', 'detail' => (string) $response['error']];
        }
        $status = (int) ($response['status'] ?? 0);
        if ($status < 200 || $status >= 300) {
            return ['ok' => false, 'error' => 'ai_http_'.$status];
        }
        $body = $response['body'];
        if (!is_array($body)) {
            return ['ok' => false, 'error' => 'ai_bad_response'];
        }

        $rows = [];
        if (isset($body['data']) && is_array($body['data'])) {
            $rows = $body['data'];
        } elseif (isset($body['models']) && is_array($body['models'])) {
            $rows = $body['models'];
        }
        $models = [];
        $seen = [];
        foreach ($rows as $row) {
            $id = '';
            if (is_array($row)) {
                $id = isset($row['id']) ? (string) $row['id'] : (isset($row['name']) ? (string) $row['name'] : '');
                if (strpos($id, 'models/') === 0) {
                    $id = substr($id, strlen('models/'));
                }
            } elseif (is_string($row)) {
                $id = $row;
            }
            $id = trim($id);
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $models[] = $id;
        }
        sort($models, SORT_STRING | SORT_FLAG_CASE);

        return ['ok' => true, 'models' => $models];
    }

    /**
     * Longer GET for /models (CurlHttpTransport defaults to 10s).
     *
     * @param string $url
     * @param string $apiKey
     * @return array{status:int, body:array|null, raw:string, error:?string}
     */
    protected static function getJsonLong($url, #[\SensitiveParameter] $apiKey)
    {
        $url = trim((string) $url);
        if (!preg_match('#^https://#i', $url)) {
            return ['status' => 0, 'body' => null, 'raw' => '', 'error' => 'https_required'];
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 0, 'body' => null, 'raw' => '', 'error' => 'curl_init_failed'];
        }
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Authorization: Bearer '.$apiKey,
            ],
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
