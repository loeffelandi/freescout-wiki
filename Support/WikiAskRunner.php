<?php

namespace Modules\Wiki\Support;

/**
 * Coordinates cache lookup, search/AI execution, and cache persistence for Wiki Ask.
 */
class WikiAskRunner
{
    /**
     * @param int $conversationId
     * @param string $scopeHash
     * @param array<string, mixed> $params
     * @param object $http HTTP transport with postJson/getJson
     * @param callable $searchFn function(string $query): array{hits?:array}
     * @param callable|null $readFn function(array $hit): string document text, empty to keep the snippet
     * @return array<string, mixed>
     */
    public static function run($conversationId, $scopeHash, #[\SensitiveParameter] array $params, $http, callable $searchFn, ?callable $readFn = null)
    {
        $cid = (int) $conversationId;
        $scope = (string) $scopeHash;
        $fromTicket = !empty($params['from_ticket']);
        $threadId = $fromTicket ? max(0, (int) ($params['thread_id'] ?? 0)) : 0;
        $question = trim((string) ($params['question'] ?? ''));
        $force = !empty($params['force']);

        $requestHash = $fromTicket
            ? WikiAskCacheStore::requestHashForTicket($threadId)
            : WikiAskCacheStore::requestHashForQuestion($question);

        if (!$force) {
            $cached = WikiAskCacheStore::findMatch($cid, $scope, $requestHash);
            if (is_array($cached)) {
                return [
                    'status' => 'success',
                    'cached' => true,
                    'entry' => $cached,
                    'answer' => (string) ($cached['answer'] ?? ''),
                    'answer_html' => (string) ($cached['answer_html'] ?? ''),
                    'sources' => is_array($cached['sources'] ?? null) ? $cached['sources'] : [],
                    'empty' => empty($cached['sources']),
                    'search_query' => (string) ($cached['search_query'] ?? ''),
                ];
            }
        }

        $endpoint = (string) ($params['endpoint'] ?? '');
        $apiKey = (string) ($params['api_key'] ?? '');
        $model = (string) ($params['model'] ?? '');
        $systemPrompt = isset($params['system_prompt']) ? (string) $params['system_prompt'] : '';

        if ($endpoint === '' || $model === '' || $apiKey === '') {
            return [
                'status' => 'error',
                'error' => 'ai_incomplete',
                'ai_error' => true,
            ];
        }

        $rewrite = WikiAsk::rewriteQuery($http, $endpoint, $apiKey, $model, $question);
        if (isset($rewrite['error'])) {
            return [
                'status' => 'error',
                'error' => (string) $rewrite['error'],
                'ai_error' => true,
            ];
        }

        $searchQuery = (string) ($rewrite['query'] ?? '');
        $search = $searchFn($searchQuery);
        if (!is_array($search)) {
            $search = [];
        }
        $hits = isset($search['hits']) && is_array($search['hits']) ? $search['hits'] : [];
        $searchErrors = isset($search['errors']) && is_array($search['errors']) ? $search['errors'] : [];

        if (!$hits) {
            $emptyMsg = WikiAsk::nothingFoundMessage();
            $emptyHtml = WikiAsk::answerHtml($emptyMsg);
            $entry = null;
            if (!$searchErrors) {
                $entry = WikiAskCacheStore::storeEntry($cid, $scope, $requestHash, [
                    'from_ticket' => $fromTicket,
                    'thread_id' => $threadId,
                    'question' => $fromTicket ? '' : $question,
                    'search_query' => $searchQuery,
                    'answer' => $emptyMsg,
                    'answer_html' => $emptyHtml,
                    'sources' => [],
                ]);
            }

            return array_merge([
                'status' => 'success',
                'cached' => false,
                'entry' => $entry,
                'answer' => $emptyMsg,
                'answer_html' => $emptyHtml,
                'sources' => [],
                'empty' => true,
                'search_query' => $searchQuery,
            ], $search);
        }

        $promptHits = $readFn ? WikiAsk::attachDocumentText($hits, $readFn) : $hits;

        $completion = WikiAsk::completeAnswer(
            $http,
            $endpoint,
            $apiKey,
            $model,
            $question,
            $promptHits,
            $systemPrompt
        );
        if (isset($completion['error'])) {
            return array_merge([
                'status' => 'error',
                'error' => (string) $completion['error'],
                'ai_error' => true,
                'search_query' => $searchQuery,
            ], $search);
        }

        $answerText = (string) ($completion['answer'] ?? '');
        $answerHtml = WikiAsk::answerHtml($answerText);
        $sources = WikiAsk::sourceList($hits);

        $entry = WikiAskCacheStore::storeEntry($cid, $scope, $requestHash, [
            'from_ticket' => $fromTicket,
            'thread_id' => $threadId,
            'question' => $fromTicket ? '' : $question,
            'search_query' => $searchQuery,
            'answer' => $answerText,
            'answer_html' => $answerHtml,
            'sources' => $sources,
        ]);

        return array_merge([
            'status' => 'success',
            'cached' => false,
            'entry' => $entry,
            'answer' => $answerText,
            'answer_html' => $answerHtml,
            'sources' => $sources,
            'empty' => false,
            'search_query' => $searchQuery,
        ], $search);
    }
}
