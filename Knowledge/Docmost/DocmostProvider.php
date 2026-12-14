<?php

namespace Modules\Wiki\Knowledge\Docmost;

use Modules\Wiki\Knowledge\CurlHttpTransport;
use Modules\Wiki\Knowledge\HttpTransport;
use Modules\Wiki\Knowledge\KnowledgeProvider;

/**
 * Docmost (Enterprise API keys). Beta / untested against live instances.
 */
class DocmostProvider implements KnowledgeProvider
{
    /** @var DocmostClient */
    protected $client;

    public function __construct(?HttpTransport $http = null)
    {
        $this->client = new DocmostClient($http ?: new CurlHttpTransport());
    }

    public function id()
    {
        return 'docmost';
    }

    public function label()
    {
        return 'Docmost';
    }

    public function supportsCustomerLink()
    {
        return true;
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
        return 'Beta, untested. Official API keys require an Enterprise license. Paste a Bearer API key. Shares have no automatic expiry.';
    }

    public function testConnection($baseUrl, #[\SensitiveParameter] $apiKey)
    {
        $result = $this->client->call($baseUrl, $apiKey, 'users/me', []);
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
        $result = $this->client->call($baseUrl, $teamApiKey, 'search', [
            'query' => (string) $query,
            'limit' => 25,
        ]);
        if (!$result['ok']) {
            return [
                'hits' => [],
                'error' => $result['error'] ?: 'search_failed',
            ];
        }

        $hits = [];
        $items = $this->listItems($result['data']);
        foreach ($items as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $space = isset($row['space']) && is_array($row['space']) ? $row['space'] : [];
            $hits[] = [
                'id' => (string) $row['id'],
                'title' => isset($row['title']) ? (string) $row['title'] : '',
                'collection' => isset($space['id']) ? (string) $space['id'] : (isset($row['spaceId']) ? (string) $row['spaceId'] : null),
                'snippet' => isset($row['highlight']) ? (string) $row['highlight'] : '',
                'url' => $this->pageUrl($baseUrl, $row),
            ];
        }

        return [
            'hits' => $hits,
            'error' => null,
        ];
    }

    public function read($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $result = $this->client->call($baseUrl, $teamApiKey, 'pages/info', [
            'pageId' => (string) $documentId,
            'format' => 'markdown',
        ]);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'read_failed',
            ];
        }

        $page = $result['data'];
        $content = isset($page['content']) ? $page['content'] : '';
        if (is_array($content)) {
            $content = json_encode($content);
        }

        return [
            'id' => (string) $page['id'],
            'title' => isset($page['title']) ? (string) $page['title'] : '',
            'text' => (string) $content,
            'url' => $this->pageUrl($baseUrl, $page),
            'collection_id' => isset($page['spaceId']) ? (string) $page['spaceId'] : null,
        ];
    }

    public function writableTree($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $spaces = $this->client->call($baseUrl, $teamApiKey, 'spaces', [
            'limit' => 100,
        ]);
        if (!$spaces['ok']) {
            return [
                'nodes' => [],
                'error' => $spaces['error'] ?: 'tree_failed',
            ];
        }

        $nodes = [];
        foreach ($this->listItems($spaces['data']) as $space) {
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

            $pages = $this->client->call($baseUrl, $teamApiKey, 'pages/sidebar-pages', [
                'spaceId' => $spaceId,
                'limit' => 100,
            ]);
            if (!$pages['ok']) {
                continue;
            }
            foreach ($this->listItems($pages['data']) as $page) {
                if (!is_array($page) || empty($page['id'])) {
                    continue;
                }
                $parent = !empty($page['parentPageId'])
                    ? (string) $page['parentPageId']
                    : $spaceId;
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
        $spaces = $this->client->call($baseUrl, $teamApiKey, 'spaces', [
            'limit' => 100,
        ]);
        if (!$spaces['ok']) {
            return false;
        }

        return count($this->listItems($spaces['data'])) > 0;
    }

    public function canWritePlace($baseUrl, #[\SensitiveParameter] $teamApiKey, $placeType, $placeId)
    {
        $placeId = (string) $placeId;
        if ($placeId === '') {
            return false;
        }

        if ($placeType === 'collection') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'spaces/info', [
                'spaceId' => $placeId,
            ]);

            return $result['ok'];
        }

        if ($placeType === 'document') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'pages/info', [
                'pageId' => $placeId,
            ]);

            return $result['ok'];
        }

        return false;
    }

    public function supportsUnpublishedDraft()
    {
        return false;
    }

    public function draftEditorSpec()
    {
        return [
            'flavor' => 'gfm',
            'content_format' => 'markdown',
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
        $body = [
            'title' => (string) $draft['title'],
            'content' => (string) $draft['text'],
            'format' => 'markdown',
        ];
        if (!empty($draft['collection_id'])) {
            $body['spaceId'] = (string) $draft['collection_id'];
        } else {
            return ['error' => 'missing_space'];
        }
        if (!empty($draft['parent_document_id'])) {
            $body['parentPageId'] = (string) $draft['parent_document_id'];
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'pages/create', $body);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'create_failed',
            ];
        }

        $page = $result['data'];

        return [
            'id' => (string) $page['id'],
            'title' => isset($page['title']) ? (string) $page['title'] : '',
            'url' => $this->pageUrl($baseUrl, $page),
        ];
    }

    public function findActiveShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $documentId = (string) $documentId;
        if ($documentId === '') {
            return null;
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'shares/for-page', [
            'pageId' => $documentId,
        ]);
        if (!$result['ok']) {
            if (in_array((int) $result['status'], [204, 404], true)) {
                return null;
            }

            return [
                'error' => $result['error'] ?: 'share_info_failed',
            ];
        }

        $share = is_array($result['data']) ? $result['data'] : null;
        if (!$share || empty($share['id'])) {
            return null;
        }

        $key = isset($share['key']) ? (string) $share['key'] : (string) $share['id'];

        return [
            'id' => (string) $share['id'],
            'url' => rtrim((string) $baseUrl, '/').'/share/'.$key,
            'expires_at' => null,
            'allow_indexing' => !empty($share['searchIndexing']),
        ];
    }

    public function canCreateShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        return $this->canWritePlace($baseUrl, $teamApiKey, 'document', $documentId);
    }

    public function customerLink($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId, array $options)
    {
        $documentId = (string) $documentId;
        $existing = $this->findActiveShare($baseUrl, $teamApiKey, $documentId);
        if (is_array($existing) && isset($existing['error'])) {
            return $existing;
        }
        if (is_array($existing) && !empty($existing['url'])) {
            if (!empty($existing['allow_indexing']) && !empty($existing['id'])) {
                $update = $this->client->call($baseUrl, $teamApiKey, 'shares/update', [
                    'shareId' => $existing['id'],
                    'searchIndexing' => false,
                    'includeSubPages' => false,
                ]);
                if ($update['ok'] && is_array($update['data'])) {
                    $key = isset($update['data']['key']) ? (string) $update['data']['key'] : (string) $update['data']['id'];

                    return [
                        'url' => rtrim((string) $baseUrl, '/').'/share/'.$key,
                        'expires_at' => null,
                        'created' => false,
                        'allow_indexing' => !empty($update['data']['searchIndexing']),
                    ];
                }
            }

            return [
                'url' => (string) $existing['url'],
                'expires_at' => null,
                'created' => false,
                'allow_indexing' => !empty($existing['allow_indexing']),
            ];
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'shares/create', [
            'pageId' => $documentId,
            'includeSubPages' => false,
            'searchIndexing' => false,
        ]);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'share_failed',
            ];
        }

        $share = $result['data'];
        $key = isset($share['key']) ? (string) $share['key'] : (string) $share['id'];

        return [
            'url' => rtrim((string) $baseUrl, '/').'/share/'.$key,
            'expires_at' => null,
            'created' => true,
            'allow_indexing' => !empty($share['searchIndexing']),
        ];
    }

    public function renderHtml($markdown)
    {
        return DocmostRenderer::toHtml($markdown);
    }

    public function readerCssClass()
    {
        return 'wiki-provider-docmost';
    }

    /**
     * @param mixed $data
     * @return array
     */
    protected function listItems($data)
    {
        if (!is_array($data)) {
            return [];
        }
        if (isset($data['items']) && is_array($data['items'])) {
            return $data['items'];
        }

        return array_values(array_filter($data, 'is_array'));
    }

    /**
     * @param string $baseUrl
     * @param array $page
     * @return string
     */
    protected function pageUrl($baseUrl, array $page)
    {
        if (!empty($page['url'])) {
            return (string) $page['url'];
        }
        $id = isset($page['id']) ? (string) $page['id'] : '';
        $slug = isset($page['slugId']) ? (string) $page['slugId'] : $id;

        return rtrim((string) $baseUrl, '/').'/p/'.$slug;
    }
}
