<?php

namespace Modules\Wiki\Knowledge\Fake;

use Modules\Wiki\Knowledge\KnowledgeProvider;

/**
 * In-memory provider for tests. Proves the core never needs Outline.
 */
class FakeProvider implements KnowledgeProvider
{
    /** @var array<int, array{id:string,title:string,collection:?string,snippet:string,url:string}> */
    public $hits = [];

    /** @var string|null */
    public $lastQuery;

    /** @var string|null */
    public $lastTeamKey;

    /** @var bool */
    public $connectionOk = true;

    /** @var array<int, array{id:string,parent_id:?string,title:string,type:string}> */
    public $writableNodes = [];

    /** @var array<string, bool> place key "type:id" => writable */
    public $writablePlaces = [];

    /** @var array<int, string> */
    public $denyReadKeys = [];

    /** @var int */
    public $writableCollectionCalls = 0;

    /** @var int */
    public $treeCalls = 0;

    /** @var array<int, array{id:string,title:string,url:string,publish:bool,collection_id:?string,parent_document_id:?string,text:string}> */
    public $createdDrafts = [];

    /** @var bool */
    public $canShare = true;

    /** @var bool */
    public $shareExpiry = true;

    /** @var bool */
    public $beta = false;

    /** @var string */
    public $note = '';

    /** @var array<int, array{id:string,document_id:string,url:string,published:bool,expires_at:?string,allow_indexing:bool}> */
    public $shares = [];

    public function id()
    {
        return 'fake';
    }

    public function label()
    {
        return 'Fake';
    }

    public function supportsCustomerLink()
    {
        return $this->canShare;
    }

    public function supportsShareExpiry()
    {
        return (bool) $this->shareExpiry;
    }

    public function isBeta()
    {
        return (bool) $this->beta;
    }

    public function maturityNote()
    {
        return (string) $this->note;
    }

    public function testConnection($baseUrl, #[\SensitiveParameter] $apiKey)
    {
        if (!$this->connectionOk) {
            return [
                'ok' => false,
                'message' => 'auth_failed',
            ];
        }

        return [
            'ok' => true,
            'message' => 'ok',
        ];
    }

    public function search($baseUrl, #[\SensitiveParameter] $teamApiKey, $query)
    {
        $this->lastQuery = $query;
        $this->lastTeamKey = $teamApiKey;

        return [
            'hits' => $this->hits,
            'error' => null,
        ];
    }

    public function read($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        if (in_array((string) $teamApiKey, $this->denyReadKeys, true)) {
            return ['error' => 'read_failed'];
        }
        $collectionId = null;
        foreach ($this->writableNodes as $node) {
            if (($node['type'] ?? '') === 'document' && ($node['id'] ?? '') === $documentId) {
                $collectionId = isset($node['parent_id']) ? $node['parent_id'] : null;
                break;
            }
        }

        return [
            'id' => $documentId,
            'title' => 'Fake',
            'text' => '',
            'url' => '',
            'collection_id' => $collectionId,
        ];
    }

    public function writableTree($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $this->treeCalls++;

        return [
            'nodes' => $this->writableNodes,
            'error' => null,
        ];
    }

    public function hasWritableCollection($baseUrl, #[\SensitiveParameter] $teamApiKey)
    {
        $this->writableCollectionCalls++;
        foreach ($this->writableNodes as $node) {
            if (($node['type'] ?? '') === 'collection') {
                return true;
            }
        }

        return false;
    }

    public function canWritePlace($baseUrl, #[\SensitiveParameter] $teamApiKey, $placeType, $placeId)
    {
        $key = (string) $placeType.':'.(string) $placeId;
        if (array_key_exists($key, $this->writablePlaces)) {
            return (bool) $this->writablePlaces[$key];
        }
        foreach ($this->writableNodes as $node) {
            if (($node['type'] ?? '') === $placeType && ($node['id'] ?? '') === $placeId) {
                return true;
            }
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
        $id = 'draft-'.(count($this->createdDrafts) + 1);
        $row = [
            'id' => $id,
            'title' => (string) $draft['title'],
            'url' => '/doc/'.$id,
            'publish' => !empty($draft['publish']),
            'collection_id' => isset($draft['collection_id']) ? $draft['collection_id'] : null,
            'parent_document_id' => isset($draft['parent_document_id']) ? $draft['parent_document_id'] : null,
            'text' => (string) $draft['text'],
        ];
        $this->createdDrafts[] = $row;

        return [
            'id' => $row['id'],
            'title' => $row['title'],
            'url' => $row['url'],
        ];
    }

    public function findActiveShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        $documentId = (string) $documentId;
        $now = time();
        foreach ($this->shares as $share) {
            if (($share['document_id'] ?? '') !== $documentId) {
                continue;
            }
            if (empty($share['published'])) {
                continue;
            }
            $expires = isset($share['expires_at']) ? $share['expires_at'] : null;
            if ($expires) {
                $ts = strtotime($expires);
                if ($ts !== false && $ts <= $now) {
                    continue;
                }
            }

            return [
                'id' => (string) $share['id'],
                'url' => (string) $share['url'],
                'expires_at' => $expires,
                'allow_indexing' => !empty($share['allow_indexing']),
            ];
        }

        return null;
    }

    public function canCreateShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        return (bool) $this->canShare;
    }

    public function customerLink($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId, array $options)
    {
        if (!$this->canShare) {
            return [
                'error' => 'unsupported',
            ];
        }

        $documentId = (string) $documentId;
        $expires = null;
        if ($this->supportsShareExpiry()) {
            $days = isset($options['days']) ? (int) $options['days'] : 7;
            if ($days < 1 || $days > 7) {
                return [
                    'error' => 'invalid_days',
                ];
            }
            $expires = gmdate('Y-m-d\TH:i:s\Z', time() + ($days * 86400));
        }

        // Same document + key → rewrite existing share (Outline findOrCreate).
        foreach ($this->shares as $i => $share) {
            if (($share['document_id'] ?? '') === $documentId) {
                $this->shares[$i]['published'] = true;
                $this->shares[$i]['expires_at'] = $expires;
                $this->shares[$i]['allow_indexing'] = false;

                return [
                    'url' => (string) $share['url'],
                    'expires_at' => $expires,
                    'created' => true,
                    'allow_indexing' => false,
                ];
            }
        }

        $id = 'share-'.(count($this->shares) + 1);
        $url = rtrim((string) $baseUrl, '/').'/s/'.$id;
        $this->shares[] = [
            'id' => $id,
            'document_id' => $documentId,
            'url' => $url,
            'published' => true,
            'expires_at' => $expires,
            'allow_indexing' => false,
        ];

        return [
            'url' => $url,
            'expires_at' => $expires,
            'created' => true,
            'allow_indexing' => false,
        ];
    }

    public function renderHtml($markdown)
    {
        return nl2br(htmlspecialchars((string) $markdown, ENT_QUOTES, 'UTF-8'), false);
    }

    public function readerCssClass()
    {
        return 'wiki-provider-fake';
    }
}
