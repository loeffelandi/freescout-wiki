<?php

namespace Modules\Wiki\Knowledge\Outline;

use Modules\Wiki\Knowledge\CurlHttpTransport;
use Modules\Wiki\Knowledge\HttpTransport;
use Modules\Wiki\Knowledge\KnowledgeProvider;

/**
 * Outline Community via public HTTPS API.
 */
class OutlineProvider implements KnowledgeProvider
{
    /** @var OutlineClient */
    protected $client;

    public function __construct(?HttpTransport $http = null)
    {
        $this->client = new OutlineClient($http ?: new CurlHttpTransport());
    }

    public function id()
    {
        return 'outline';
    }

    public function label()
    {
        return 'Outline';
    }

    public function supportsCustomerLink()
    {
        return true;
    }

    public function supportsShareExpiry()
    {
        return true;
    }

    public function isBeta()
    {
        return false;
    }

    public function maturityNote()
    {
        return '';
    }

    public function testConnection($baseUrl, #[\SensitiveParameter] $apiKey)
    {
        $result = $this->client->call($baseUrl, $apiKey, 'auth.info', []);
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
        $result = $this->client->call($baseUrl, $teamApiKey, 'documents.search', [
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
        $data = is_array($result['data']) ? $result['data'] : [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                continue;
            }
            $document = isset($row['document']) && is_array($row['document']) ? $row['document'] : $row;
            if (empty($document['id'])) {
                continue;
            }
            $hits[] = [
                'id' => (string) $document['id'],
                'title' => isset($document['title']) ? (string) $document['title'] : '',
                'collection' => isset($document['collectionId']) ? (string) $document['collectionId'] : null,
                'snippet' => isset($row['context']) ? (string) $row['context'] : (isset($row['ranking']) ? '' : ''),
                'url' => isset($document['url']) ? (string) $document['url'] : '',
            ];
        }

        return [
            'hits' => $hits,
            'error' => null,
        ];
    }

    public function read($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $result = $this->client->call($baseUrl, $teamApiKey, 'documents.info', [
            'id' => (string) $documentId,
        ]);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'read_failed',
            ];
        }

        $doc = $result['data'];

        return [
            'id' => (string) $doc['id'],
            'title' => isset($doc['title']) ? (string) $doc['title'] : '',
            'text' => isset($doc['text']) ? (string) $doc['text'] : '',
            'url' => isset($doc['url']) ? (string) $doc['url'] : '',
            'collection_id' => isset($doc['collectionId']) ? (string) $doc['collectionId'] : null,
        ];
    }

    public function writableTree($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $result = $this->client->call($baseUrl, $teamApiKey, 'collections.list', [
            'limit' => 100,
        ]);
        if (!$result['ok']) {
            return [
                'nodes' => [],
                'error' => $result['error'] ?: 'tree_failed',
            ];
        }

        $nodes = [];
        $data = is_array($result['data']) ? $result['data'] : [];
        $policiesById = $this->indexPolicies(isset($result['policies']) && is_array($result['policies']) ? $result['policies'] : []);
        foreach ($data as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            if (!$this->canWriteCollection($row, $policiesById)) {
                continue;
            }
            $collectionId = (string) $row['id'];
            $nodes[] = [
                'id' => $collectionId,
                'parent_id' => null,
                'title' => isset($row['name']) ? (string) $row['name'] : $collectionId,
                'type' => 'collection',
            ];

            $tree = $this->client->call($baseUrl, $teamApiKey, 'collections.documents', [
                'id' => $collectionId,
            ]);
            if ($tree['ok'] && is_array($tree['data'])) {
                $this->appendDocumentTree($nodes, $tree['data'], $collectionId);
                continue;
            }

            $docs = $this->client->call($baseUrl, $teamApiKey, 'documents.list', [
                'collectionId' => $collectionId,
                'limit' => 50,
            ]);
            if (!$docs['ok'] || !is_array($docs['data'])) {
                continue;
            }
            foreach ($docs['data'] as $doc) {
                if (!is_array($doc) || empty($doc['id'])) {
                    continue;
                }
                $parent = !empty($doc['parentDocumentId'])
                    ? (string) $doc['parentDocumentId']
                    : $collectionId;
                $nodes[] = [
                    'id' => (string) $doc['id'],
                    'parent_id' => $parent,
                    'title' => isset($doc['title']) ? (string) $doc['title'] : (string) $doc['id'],
                    'type' => 'document',
                ];
            }
        }

        return [
            'nodes' => $nodes,
            'error' => null,
        ];
    }

    /**
     * Flatten Outline's nested collections.documents tree while preserving exact hierarchy order.
     *
     * @param array $nodes
     * @param array $items
     * @param string $parentId
     * @return void
     */
    protected function appendDocumentTree(array &$nodes, array $items, $parentId)
    {
        foreach ($items as $doc) {
            if (!is_array($doc) || empty($doc['id'])) {
                continue;
            }
            $docId = (string) $doc['id'];
            $nodes[] = [
                'id' => $docId,
                'parent_id' => $parentId,
                'title' => isset($doc['title']) ? (string) $doc['title'] : $docId,
                'type' => 'document',
            ];
            if (!empty($doc['children']) && is_array($doc['children'])) {
                $this->appendDocumentTree($nodes, $doc['children'], $docId);
            }
        }
    }

    public function hasWritableCollection($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $result = $this->client->call($baseUrl, $teamApiKey, 'collections.list', [
            'limit' => 100,
        ]);
        if (!$result['ok'] || !is_array($result['data'])) {
            return false;
        }
        $policiesById = $this->indexPolicies(isset($result['policies']) && is_array($result['policies']) ? $result['policies'] : []);
        foreach ($result['data'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($this->canWriteCollection($row, $policiesById)) {
                return true;
            }
        }

        return false;
    }

    public function canWritePlace($baseUrl, #[\SensitiveParameter] $teamApiKey, $placeType, $placeId)
    {
        $placeType = (string) $placeType;
        $placeId = (string) $placeId;
        if ($placeId === '') {
            return false;
        }

        if ($placeType === 'collection') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'collections.info', [
                'id' => $placeId,
            ]);
            if (!$result['ok'] || !is_array($result['data'])) {
                return false;
            }
            $policiesById = $this->indexPolicies(isset($result['policies']) && is_array($result['policies']) ? $result['policies'] : []);

            return $this->canWriteCollection($result['data'], $policiesById);
        }

        if ($placeType === 'document') {
            $result = $this->client->call($baseUrl, $teamApiKey, 'documents.info', [
                'id' => $placeId,
            ]);
            if (!$result['ok'] || !is_array($result['data'])) {
                return false;
            }
            // Creating a child uses the parent document's collection membership.
            $collectionId = isset($result['data']['collectionId']) ? (string) $result['data']['collectionId'] : '';
            if ($collectionId === '') {
                return false;
            }

            return $this->canWritePlace($baseUrl, $teamApiKey, 'collection', $collectionId);
        }

        return false;
    }

    /**
     * Index Outline policies by resource id.
     *
     * @param array $policies
     * @return array<string, array>
     */
    protected function indexPolicies(array $policies)
    {
        $out = [];
        foreach ($policies as $policy) {
            if (is_array($policy) && !empty($policy['id']) && isset($policy['abilities']) && is_array($policy['abilities'])) {
                $out[(string) $policy['id']] = $policy['abilities'];
            }
        }

        return $out;
    }

    /**
     * Check whether this key can create documents in a collection.
     * Outline's collection.permission is only the workspace default; actual user/group
     * write rights live in policies[].abilities.createDocument.
     *
     * @param array $row
     * @param array<string, array> $policiesById
     * @return bool
     */
    protected function canWriteCollection(array $row, array $policiesById)
    {
        $id = isset($row['id']) ? (string) $row['id'] : '';
        if ($id !== '' && isset($policiesById[$id])) {
            $abilities = $policiesById[$id];
            if (array_key_exists('createDocument', $abilities)) {
                return !empty($abilities['createDocument']);
            }
            if (array_key_exists('updateDocument', $abilities)) {
                return !empty($abilities['updateDocument']);
            }
        }

        $permission = isset($row['permission']) ? $row['permission'] : null;

        return $this->isWritePermission($permission);
    }

    /**
     * @param mixed $permission
     * @return bool
     */
    protected function isWritePermission($permission)
    {
        if ($permission === null || $permission === '') {
            return false;
        }
        $p = strtolower((string) $permission);
        if (in_array($p, ['read_write', 'readwrite', 'admin', 'write', 'edit'], true)) {
            return true;
        }

        return strpos($p, 'write') !== false;
    }

    public function supportsUnpublishedDraft()
    {
        return true;
    }

    public function draftEditorSpec()
    {
        return [
            'flavor' => 'outline_gfm',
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
            'text' => (string) $draft['text'],
            'publish' => !empty($draft['publish']),
        ];
        if (!empty($draft['collection_id'])) {
            $body['collectionId'] = (string) $draft['collection_id'];
        }
        if (!empty($draft['parent_document_id'])) {
            $body['parentDocumentId'] = (string) $draft['parent_document_id'];
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'documents.create', $body);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'create_failed',
            ];
        }

        $doc = $result['data'];

        return [
            'id' => (string) $doc['id'],
            'title' => isset($doc['title']) ? (string) $doc['title'] : '',
            'url' => isset($doc['url']) ? (string) $doc['url'] : '',
        ];
    }

    public function renderHtml($markdown)
    {
        return OutlineRenderer::toHtml($markdown);
    }

    public function readerCssClass()
    {
        return 'wiki-provider-outline';
    }

    public function findActiveShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $documentId = (string) $documentId;
        if ($documentId === '') {
            return null;
        }

        // Outline: shares.info accepts documentId and returns 204 when no share exists.
        $result = $this->client->call($baseUrl, $teamApiKey, 'shares.info', [
            'documentId' => $documentId,
        ]);
        if (!$result['ok']) {
            $err = (string) ($result['error'] ?: '');
            if ($result['status'] === 204 || $result['status'] === 404 || stripos($err, 'not_found') !== false || stripos($err, 'not found') !== false) {
                return null;
            }

            return [
                'error' => $err !== '' ? $err : 'share_info_failed',
            ];
        }

        $data = is_array($result['data']) ? $result['data'] : [];
        $rows = [];
        if (isset($data['shares']) && is_array($data['shares'])) {
            $rows = $data['shares'];
        } elseif (!empty($data['id'])) {
            $rows = [$data];
        }

        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['id']) || empty($row['published'])) {
                continue;
            }

            $expiresAt = isset($row['expiresAt']) ? (string) $row['expiresAt'] : '';
            if ($expiresAt !== '') {
                $ts = strtotime($expiresAt);
                if ($ts !== false && $ts <= time()) {
                    continue;
                }
            }

            $url = !empty($row['url'])
                ? (string) $row['url']
                : rtrim((string) $baseUrl, '/').'/s/'.(string) $row['id'];

            return [
                'id' => (string) $row['id'],
                'url' => $url,
                'expires_at' => $expiresAt !== '' ? $expiresAt : null,
                'allow_indexing' => !empty($row['allowIndexing']),
            ];
        }

        return null;
    }

    public function canCreateShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $documentId = (string) $documentId;
        if ($documentId === '') {
            return false;
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'documents.info', [
            'id' => $documentId,
        ]);
        if (!$result['ok']) {
            return false;
        }

        $policies = isset($result['policies']) && is_array($result['policies']) ? $result['policies'] : [];
        if (!$policies) {
            return true;
        }
        foreach ($policies as $policy) {
            if (!is_array($policy) || !isset($policy['abilities']) || !is_array($policy['abilities'])) {
                continue;
            }
            if (isset($policy['id']) && (string) $policy['id'] !== $documentId) {
                continue;
            }
            if (array_key_exists('share', $policy['abilities'])) {
                return !empty($policy['abilities']['share']);
            }
        }
        $first = $policies[0] ?? null;
        if (is_array($first) && isset($first['abilities']) && is_array($first['abilities']) && array_key_exists('share', $first['abilities'])) {
            return !empty($first['abilities']['share']);
        }

        return true;
    }

    public function customerLink($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId, array $options)
    {
        $days = isset($options['days']) ? (int) $options['days'] : 7;
        if ($days < 1 || $days > 7) {
            return [
                'error' => 'invalid_days',
            ];
        }

        // Outline create only accepts documentId/collectionId + expiresAt; publish via update.
        $expires = gmdate('Y-m-d\TH:i:s\Z', time() + ($days * 86400));
        $result = $this->client->call($baseUrl, $teamApiKey, 'shares.create', [
            'documentId' => (string) $documentId,
            'expiresAt' => $expires,
        ]);
        if (!$result['ok'] || !is_array($result['data']) || empty($result['data']['id'])) {
            return [
                'error' => $result['error'] ?: 'share_failed',
            ];
        }

        $share = $result['data'];
        $shareId = (string) $share['id'];
        $update = $this->client->call($baseUrl, $teamApiKey, 'shares.update', [
            'id' => $shareId,
            'published' => true,
            'allowIndexing' => false,
            'includeChildDocuments' => false,
            'expiresAt' => $expires,
        ]);
        if (!$update['ok'] || !is_array($update['data'])) {
            return [
                'error' => $update['error'] ?: 'share_publish_failed',
            ];
        }

        $share = $update['data'];
        $url = '';
        if (!empty($share['url'])) {
            $url = (string) $share['url'];
        } else {
            $url = rtrim((string) $baseUrl, '/').'/s/'.$shareId;
        }

        return [
            'url' => $url,
            'expires_at' => isset($share['expiresAt']) ? (string) $share['expiresAt'] : $expires,
            'created' => true,
            'allow_indexing' => !empty($share['allowIndexing']),
        ];
    }
}
