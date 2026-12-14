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
        return false;
    }

    public function testConnection($baseUrl, $apiKey)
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

    public function search($baseUrl, $teamApiKey, $query)
    {
        $this->lastQuery = $query;
        $this->lastTeamKey = $teamApiKey;

        return [
            'hits' => $this->hits,
            'error' => null,
        ];
    }

    public function read($baseUrl, $teamApiKey, $documentId)
    {
        return [
            'id' => $documentId,
            'title' => 'Fake',
            'text' => '',
            'url' => '',
        ];
    }

    public function writableTree($baseUrl, $teamApiKey)
    {
        return [
            'nodes' => [],
            'error' => null,
        ];
    }

    public function createDraft($baseUrl, $teamApiKey, array $draft)
    {
        return [
            'error' => 'not_implemented',
        ];
    }

    public function customerLink($baseUrl, $teamApiKey, $documentId, array $options)
    {
        return [
            'error' => 'unsupported',
        ];
    }
}
