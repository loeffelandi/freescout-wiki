<?php

namespace Modules\Wiki\Knowledge\BookStack;

use Modules\Wiki\Knowledge\CurlHttpTransport;
use Modules\Wiki\Knowledge\HttpTransport;
use Modules\Wiki\Knowledge\KnowledgeProvider;

/**
 * BookStack via REST API. Beta / untested. No customer share links.
 */
class BookStackProvider implements KnowledgeProvider
{
    /** @var BookStackClient */
    protected $client;

    public function __construct(?HttpTransport $http = null)
    {
        $this->client = new BookStackClient($http ?: new CurlHttpTransport());
    }

    public function id()
    {
        return 'bookstack';
    }

    public function label()
    {
        return 'BookStack';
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
        return 'Beta, untested. Paste API token as tokenId:tokenSecret. No customer share links.';
    }

    public function testConnection($baseUrl, #[\SensitiveParameter] $apiKey)
    {
        $result = $this->client->call($baseUrl, $apiKey, 'GET', 'pages', null, ['count' => 1]);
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
        $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'search', null, [
            'query' => (string) $query,
            'count' => 25,
        ]);
        if (!$result['ok']) {
            return [
                'hits' => [],
                'error' => $result['error'] ?: 'search_failed',
            ];
        }

        $hits = [];
        $data = is_array($result['data']) ? $result['data'] : [];
        $rows = isset($data['data']) && is_array($data['data']) ? $data['data'] : [];
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $type = isset($row['type']) ? (string) $row['type'] : 'page';
            if ($type !== '' && $type !== 'page') {
                continue;
            }
            $hits[] = [
                'id' => (string) $row['id'],
                'title' => isset($row['name']) ? (string) $row['name'] : (isset($row['title']) ? (string) $row['title'] : ''),
                'collection' => isset($row['book_id']) ? (string) $row['book_id'] : null,
                'snippet' => isset($row['preview_html']['content']) ? strip_tags((string) $row['preview_html']['content']) : '',
                'url' => isset($row['url']) ? (string) $row['url'] : rtrim((string) $baseUrl, '/').'/books',
            ];
        }

        return [
            'hits' => $hits,
            'error' => null,
        ];
    }

    public function read($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'pages/'.rawurlencode((string) $documentId));
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'read_failed',
            ];
        }

        $page = $result['data'];
        $text = '';
        if (!empty($page['markdown'])) {
            $text = (string) $page['markdown'];
        } elseif (!empty($page['html'])) {
            $text = (string) $page['html'];
        } elseif (!empty($page['raw_html'])) {
            $text = (string) $page['raw_html'];
        }

        return [
            'id' => (string) $page['id'],
            'title' => isset($page['name']) ? (string) $page['name'] : '',
            'text' => $text,
            'url' => isset($page['url']) ? (string) $page['url'] : '',
            'collection_id' => isset($page['book_id']) ? (string) $page['book_id'] : null,
        ];
    }

    public function writableTree($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $books = $this->client->call($baseUrl, $teamApiKey, 'GET', 'books', null, ['count' => 100]);
        if (!$books['ok']) {
            return [
                'nodes' => [],
                'error' => $books['error'] ?: 'tree_failed',
            ];
        }

        $nodes = [];
        $list = isset($books['data']['data']) && is_array($books['data']['data']) ? $books['data']['data'] : [];
        foreach ($list as $book) {
            if (!is_array($book) || empty($book['id'])) {
                continue;
            }
            $bookId = (string) $book['id'];
            $nodes[] = [
                'id' => $bookId,
                'parent_id' => null,
                'title' => isset($book['name']) ? (string) $book['name'] : $bookId,
                'type' => 'collection',
            ];

            $detail = $this->client->call($baseUrl, $teamApiKey, 'GET', 'books/'.rawurlencode($bookId));
            if (!$detail['ok'] || !is_array($detail['data'])) {
                continue;
            }
            $contents = isset($detail['data']['contents']) && is_array($detail['data']['contents'])
                ? $detail['data']['contents']
                : [];
            foreach ($contents as $item) {
                if (!is_array($item) || empty($item['id'])) {
                    continue;
                }
                $type = isset($item['type']) ? (string) $item['type'] : 'page';
                if ($type === 'chapter') {
                    $chapterId = 'chapter:'.(string) $item['id'];
                    $nodes[] = [
                        'id' => $chapterId,
                        'parent_id' => $bookId,
                        'title' => isset($item['name']) ? (string) $item['name'] : $chapterId,
                        'type' => 'collection',
                    ];
                    $pages = isset($item['pages']) && is_array($item['pages']) ? $item['pages'] : [];
                    foreach ($pages as $page) {
                        if (!is_array($page) || empty($page['id'])) {
                            continue;
                        }
                        $nodes[] = [
                            'id' => (string) $page['id'],
                            'parent_id' => $chapterId,
                            'title' => isset($page['name']) ? (string) $page['name'] : (string) $page['id'],
                            'type' => 'document',
                        ];
                    }
                } elseif ($type === 'page') {
                    $nodes[] = [
                        'id' => (string) $item['id'],
                        'parent_id' => $bookId,
                        'title' => isset($item['name']) ? (string) $item['name'] : (string) $item['id'],
                        'type' => 'document',
                    ];
                }
            }
        }

        return [
            'nodes' => $nodes,
            'error' => null,
        ];
    }

    public function hasWritableCollection($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $books = $this->client->call($baseUrl, $teamApiKey, 'GET', 'books', null, ['count' => 1]);
        if (!$books['ok']) {
            return false;
        }
        $list = isset($books['data']['data']) && is_array($books['data']['data']) ? $books['data']['data'] : [];

        return count($list) > 0;
    }

    public function canWritePlace($baseUrl, #[\SensitiveParameter] $teamApiKey, $placeType, $placeId)
    {
        $placeId = (string) $placeId;
        if ($placeId === '') {
            return false;
        }

        if ($placeType === 'collection') {
            if (strpos($placeId, 'chapter:') === 0) {
                $id = substr($placeId, 8);
                $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'chapters/'.rawurlencode($id));

                return $result['ok'];
            }
            $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'books/'.rawurlencode($placeId));

            return $result['ok'];
        }

        if ($placeType === 'document') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'GET', 'pages/'.rawurlencode($placeId));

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
            'name' => (string) $draft['title'],
            'markdown' => (string) $draft['text'],
        ];
        $collectionId = isset($draft['collection_id']) ? (string) $draft['collection_id'] : '';
        $parentId = isset($draft['parent_document_id']) ? (string) $draft['parent_document_id'] : '';

        if ($parentId !== '') {
            // Parent page: put new page in same book as parent.
            $parent = $this->client->call($baseUrl, $teamApiKey, 'GET', 'pages/'.rawurlencode($parentId));
            if (!$parent['ok'] || !is_array($parent['data']) || empty($parent['data']['book_id'])) {
                return ['error' => 'parent_unavailable'];
            }
            $body['book_id'] = (int) $parent['data']['book_id'];
            if (!empty($parent['data']['chapter_id'])) {
                $body['chapter_id'] = (int) $parent['data']['chapter_id'];
            }
        } elseif (strpos($collectionId, 'chapter:') === 0) {
            $chapterId = (int) substr($collectionId, 8);
            if ($chapterId <= 0) {
                return ['error' => 'chapter_unavailable'];
            }
            $chapter = $this->client->call($baseUrl, $teamApiKey, 'GET', 'chapters/'.rawurlencode((string) $chapterId));
            if (!$chapter['ok'] || !is_array($chapter['data'])) {
                return ['error' => 'chapter_unavailable'];
            }
            $body['chapter_id'] = $chapterId;
        } elseif ($collectionId !== '') {
            $body['book_id'] = (int) $collectionId;
        } else {
            return ['error' => 'missing_book'];
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'POST', 'pages', $body);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'create_failed',
            ];
        }

        $page = $result['data'];

        return [
            'id' => (string) $page['id'],
            'title' => isset($page['name']) ? (string) $page['name'] : '',
            'url' => isset($page['url']) ? (string) $page['url'] : '',
        ];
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
        return BookStackRenderer::toHtml($markdown);
    }

    public function readerCssClass()
    {
        return 'wiki-provider-bookstack';
    }
}
