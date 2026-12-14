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

    public function listGroups($baseUrl, $adminApiKey)
    {
        $result = $this->client->call($baseUrl, $adminApiKey, 'groups.list', [
            'limit' => 100,
        ]);
        if (!$result['ok']) {
            return [];
        }

        $groups = [];
        $data = is_array($result['data']) ? $result['data'] : [];
        foreach ($data as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $groups[] = [
                'id' => (string) $row['id'],
                'name' => isset($row['name']) ? (string) $row['name'] : (string) $row['id'],
            ];
        }

        return $groups;
    }

    public function search($baseUrl, $teamApiKey, $query)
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

    public function read($baseUrl, $teamApiKey, $documentId)
    {
        $result = $this->client->call($baseUrl, $teamApiKey, 'documents.info', [
            'id' => (string) $documentId,
        ]);
        if (!$result['ok'] || !is_array($result['data'])) {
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
        ];
    }

    public function writableTree($baseUrl, $teamApiKey)
    {
        // Collections the key can see; write checks happen when creating.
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
        foreach ($data as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $nodes[] = [
                'id' => (string) $row['id'],
                'parent_id' => null,
                'title' => isset($row['name']) ? (string) $row['name'] : (string) $row['id'],
                'type' => 'collection',
            ];
        }

        return [
            'nodes' => $nodes,
            'error' => null,
        ];
    }

    public function createDraft($baseUrl, $teamApiKey, array $draft)
    {
        $body = [
            'title' => (string) $draft['title'],
            'text' => (string) $draft['text'],
            'publish' => false,
        ];
        if (!empty($draft['collection_id'])) {
            $body['collectionId'] = (string) $draft['collection_id'];
        }
        if (!empty($draft['parent_document_id'])) {
            $body['parentDocumentId'] = (string) $draft['parent_document_id'];
        }

        $result = $this->client->call($baseUrl, $teamApiKey, 'documents.create', $body);
        if (!$result['ok'] || !is_array($result['data'])) {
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

    public function customerLink($baseUrl, $teamApiKey, $documentId, array $options)
    {
        $days = isset($options['days']) ? (int) $options['days'] : 7;
        if ($days < 1 || $days > 7) {
            return [
                'error' => 'invalid_days',
            ];
        }

        $expires = gmdate('Y-m-d\TH:i:s\Z', time() + ($days * 86400));
        $result = $this->client->call($baseUrl, $teamApiKey, 'shares.create', [
            'documentId' => (string) $documentId,
            'published' => true,
            'allowIndexing' => false,
            'includeChildDocuments' => false,
            'expiresAt' => $expires,
        ]);
        if (!$result['ok'] || !is_array($result['data'])) {
            return [
                'error' => $result['error'] ?: 'share_failed',
            ];
        }

        $share = $result['data'];
        $url = '';
        if (!empty($share['url'])) {
            $url = (string) $share['url'];
        } elseif (!empty($share['id'])) {
            $url = rtrim((string) $baseUrl, '/').'/s/'.(string) $share['id'];
        }

        return [
            'url' => $url,
            'expires_at' => isset($share['expiresAt']) ? (string) $share['expiresAt'] : $expires,
            'created' => true,
        ];
    }
}
