<?php

namespace Modules\Wiki\Knowledge\Confluence;

use Modules\Wiki\Knowledge\CurlHttpTransport;
use Modules\Wiki\Knowledge\HttpTransport;
use Modules\Wiki\Knowledge\KnowledgeProvider;
use Modules\Wiki\Knowledge\SimpleHtmlRenderer;

/**
 * Confluence Cloud. Beta / untested. No customer share via REST.
 */
class ConfluenceProvider implements KnowledgeProvider
{
    /** @var ConfluenceClient */
    protected $client;

    public function __construct(?HttpTransport $http = null)
    {
        $this->client = new ConfluenceClient($http ?: new CurlHttpTransport());
    }

    public function id()
    {
        return 'confluence';
    }

    public function label()
    {
        return 'Confluence Cloud';
    }

    public function supportsCustomerLink()
    {
        return false;
    }

    public function supportsShareExpiry()
    {
        return false;
    }

    public function isBeta()
    {
        return true;
    }

    public function maturityNote()
    {
        return 'Beta, untested. Paste credentials as email:apiToken. Base URL like https://your.atlassian.net/wiki. No customer share via API.';
    }

    public function testConnection($baseUrl, #[\SensitiveParameter] $apiKey)
    {
        $result = $this->client->call($baseUrl, $apiKey, 'GET', 'api/v2/spaces', null, ['limit' => 1]);
        if (!$result['ok']) {
            return [
                'ok' => false,
                'message' => (string) ($result['error'] ?: 'auth_failed'),
            ];
        }

        return [
            'ok' => true,
            'message' => 'ok',
        ];
    }

    public function search($baseUrl, #[\SensitiveParameter] $teamApiKey, $query)
    {
        $q = trim((string) $query);
        if ($q === '') {
            return [
                'hits' => [],
                'error' => null,
            ];
        }
        $safeQ = str_replace(['\\', '"'], ['\\\\', '\"'], $q);
        $cql = 'type=page AND text~"'.$safeQ.'"';
        $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'rest/api/search', null, [
            'cql' => $cql,
            'limit' => 25,
        ]);
        if (!$result['ok']) {
            return [
                'hits' => [],
                'error' => $result['error'] ?: 'search_failed',
            ];
        }

        $hits = [];
        $rows = isset($result['data']['results']) && is_array($result['data']['results'])
            ? $result['data']['results']
            : [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $content = isset($row['content']) && is_array($row['content']) ? $row['content'] : $row;
            if (empty($content['id'])) {
                continue;
            }
            $space = isset($content['space']) && is_array($content['space']) ? $content['space'] : [];
            $webui = '';
            if (isset($content['_links']['webui'])) {
                $webui = $this->webuiUrl($baseUrl, (string) $content['_links']['webui']);
            }
            $hits[] = [
                'id' => (string) $content['id'],
                'title' => isset($content['title']) ? (string) $content['title'] : (isset($row['title']) ? (string) $row['title'] : ''),
                'collection' => isset($space['id']) ? (string) $space['id'] : (isset($space['key']) ? (string) $space['key'] : null),
                'snippet' => isset($row['excerpt']) ? strip_tags((string) $row['excerpt']) : '',
                'url' => $webui,
            ];
        }

        return [
            'hits' => $hits,
            'error' => null,
        ];
    }

    public function read($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $result = $this->client->call(
            $baseUrl,
            $teamApiKey,
            'GET',
            'api/v2/pages/'.rawurlencode((string) $documentId),
            null,
            ['body-format' => 'export_view']
        );
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'read_failed',
            ];
        }

        $page = $result['data'];
        $text = '';
        if (isset($page['body']['export_view']['value'])) {
            $text = (string) $page['body']['export_view']['value'];
        } elseif (isset($page['body']['storage']['value'])) {
            $text = (string) $page['body']['storage']['value'];
        }

        $url = '';
        if (isset($page['_links']['webui'])) {
            $url = $this->webuiUrl($baseUrl, (string) $page['_links']['webui']);
        }

        return [
            'id' => (string) $page['id'],
            'title' => isset($page['title']) ? (string) $page['title'] : '',
            'text' => $text,
            'url' => $url,
            'collection_id' => isset($page['spaceId']) ? (string) $page['spaceId'] : null,
        ];
    }

    public function writableTree($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $spaces = $this->client->call($baseUrl, $teamApiKey, 'GET', 'api/v2/spaces', null, ['limit' => 50]);
        if (!$spaces['ok']) {
            return [
                'nodes' => [],
                'error' => $spaces['error'] ?: 'tree_failed',
            ];
        }

        $nodes = [];
        $spaceRows = isset($spaces['data']['results']) && is_array($spaces['data']['results'])
            ? $spaces['data']['results']
            : [];
        foreach ($spaceRows as $space) {
            if (!is_array($space) || empty($space['id'])) {
                continue;
            }
            $spaceId = (string) $space['id'];
            $nodes[] = [
                'id' => $spaceId,
                'parent_id' => null,
                'title' => isset($space['name']) ? (string) $space['name'] : $spaceId,
                'type' => 'collection',
            ];

            $pages = $this->client->call(
                $baseUrl,
                $teamApiKey,
                'GET',
                'api/v2/spaces/'.rawurlencode($spaceId).'/pages',
                null,
                ['limit' => 50]
            );
            if (!$pages['ok']) {
                continue;
            }
            $pageRows = isset($pages['data']['results']) && is_array($pages['data']['results'])
                ? $pages['data']['results']
                : [];
            foreach ($pageRows as $page) {
                if (!is_array($page) || empty($page['id'])) {
                    continue;
                }
                $parent = !empty($page['parentId']) ? (string) $page['parentId'] : $spaceId;
                $nodes[] = [
                    'id' => (string) $page['id'],
                    'parent_id' => $parent,
                    'title' => isset($page['title']) ? (string) $page['title'] : (string) $page['id'],
                    'type' => 'document',
                ];
            }
        }

        return [
            'nodes' => $nodes,
            'error' => null,
        ];
    }

    public function hasWritableCollection($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $spaces = $this->client->call($baseUrl, $teamApiKey, 'GET', 'api/v2/spaces', null, ['limit' => 1]);
        if (!$spaces['ok']) {
            return false;
        }
        $rows = isset($spaces['data']['results']) && is_array($spaces['data']['results'])
            ? $spaces['data']['results']
            : [];

        return count($rows) > 0;
    }

    public function canWritePlace($baseUrl, #[\SensitiveParameter] $teamApiKey, $placeType, $placeId)
    {
        $placeId = (string) $placeId;
        if ($placeId === '') {
            return false;
        }

        if ($placeType === 'collection') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'api/v2/spaces/'.rawurlencode($placeId));

            return $result['ok'];
        }

        if ($placeType === 'document') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'api/v2/pages/'.rawurlencode($placeId));

            return $result['ok'];
        }

        return false;
    }

    public function supportsUnpublishedDraft()
    {
        return true;
    }

    public function draftEditorSpec()
    {
        return [
            'flavor' => 'confluence_storage',
            'content_format' => 'html',
            'features' => [
                'headings' => true,
                'strikethrough' => true,
                'tables' => true,
                'blockquote' => true,
                'code_block' => true,
                'hr' => true,
                'links' => true,
            ],
        ];
    }

    public function createDraft($baseUrl, #[\SensitiveParameter] $teamApiKey, array $draft)
    {
        $spaceId = isset($draft['collection_id']) ? (string) $draft['collection_id'] : '';
        if ($spaceId === '') {
            return ['error' => 'missing_space'];
        }

        $rawText = (string) $draft['text'];
        $isHtml = isset($draft['content_format']) && $draft['content_format'] === 'html';
        if ($isHtml) {
            $storageValue = SimpleHtmlRenderer::fromHtml($rawText);
        } else {
            $storageValue = '<p>'.nl2br(htmlspecialchars($rawText, ENT_QUOTES, 'UTF-8'), false).'</p>';
        }

        $body = [
            'spaceId' => $spaceId,
            'status' => !empty($draft['publish']) ? 'current' : 'draft',
            'title' => (string) $draft['title'],
            'body' => [
                'representation' => 'storage',
                'value' => $storageValue,
            ],
        ];
        if (!empty($draft['parent_document_id'])) {
            $body['parentId'] = (string) $draft['parent_document_id'];
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'POST', 'api/v2/pages', $body);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'create_failed',
            ];
        }

        $page = $result['data'];
        $url = '';
        if (isset($page['_links']['webui'])) {
            $url = $this->webuiUrl($baseUrl, (string) $page['_links']['webui']);
        }

        return [
            'id' => (string) $page['id'],
            'title' => isset($page['title']) ? (string) $page['title'] : '',
            'url' => $url,
        ];
    }

    /**
     * Join Confluence base URL and relative webui path without missing slashes or double /wiki/wiki prefixes.
     *
     * @param string $baseUrl
     * @param string $webui
     * @return string
     */
    protected function webuiUrl($baseUrl, $webui)
    {
        $webui = trim((string) $webui);
        if ($webui === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $webui)) {
            return $webui;
        }
        $base = rtrim(trim((string) $baseUrl), '/');
        $path = '/'.ltrim($webui, '/');
        $basePath = rtrim((string) parse_url($base, PHP_URL_PATH), '/');
        if ($basePath !== '' && ($path === $basePath || strpos($path, $basePath.'/') === 0)) {
            $path = substr($path, strlen($basePath));
        }

        return $base.$path;
    }

    public function findActiveShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        return null;
    }

    public function canCreateShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        return false;
    }

    public function customerLink($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId, array $options)
    {
        return [
            'error' => 'unsupported',
        ];
    }

    public function renderHtml($markdown)
    {
        return ConfluenceRenderer::toHtml($markdown);
    }

    public function readerCssClass()
    {
        return 'wiki-provider-confluence';
    }
}
