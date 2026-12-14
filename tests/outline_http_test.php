<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;

$http = new FakeHttpTransport();
$http->responses['auth.info'] = [
    'status' => 200,
    'body' => [
        'ok' => true,
        'data' => [
            'user' => ['id' => 'u1', 'name' => 'Bot'],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$http->responses['documents.search'] = [
    'status' => 200,
    'body' => [
        'ok' => true,
        'data' => [
            [
                'context' => 'vacation days',
                'document' => [
                    'id' => 'd1',
                    'title' => 'Leave',
                    'collectionId' => 'c1',
                    'url' => '/doc/leave',
                ],
            ],
        ],
    ],
    'raw' => '',
    'error' => null,
];

$provider = new OutlineProvider($http);

$probe = $provider->testConnection('https://knowledge.example.com', 'team-key');
expect('connection test ok', $probe['ok'] === true);
expect('auth.info used team key', $http->calls[0]['api_key'] === 'team-key');
expect('auth.info endpoint', strpos($http->calls[0]['url'], '/api/auth.info') !== false);

$search = $provider->search('https://knowledge.example.com', 'team-key', 'leave');
expect('search hits', count($search['hits']) === 1 && $search['hits'][0]['id'] === 'd1');
$searchCall = $http->calls[count($http->calls) - 1];
expect('search used team key', $searchCall['api_key'] === 'team-key');
expect('search endpoint', strpos($searchCall['url'], '/api/documents.search') !== false);

$failHttp = new FakeHttpTransport();
$failHttp->responses['documents.search'] = [
    'status' => 403,
    'body' => ['ok' => false, 'message' => 'forbidden'],
    'raw' => '',
    'error' => null,
];
$failProvider = new OutlineProvider($failHttp);
$failedSearch = $failProvider->search('https://knowledge.example.com', 'bad-key', 'x');
expect('search error surfaced', $failedSearch['error'] !== null && $failedSearch['hits'] === []);

// Defensive missing id on HTTP 200 read and createDraft
$missingHttp = new FakeHttpTransport();
$missingHttp->responses['documents.info'] = [
    'status' => 200,
    'body' => ['ok' => true, 'data' => ['title' => 'No ID']],
    'raw' => '',
    'error' => null,
];
$missingHttp->responses['documents.create'] = [
    'status' => 200,
    'body' => ['ok' => true, 'data' => ['title' => 'No ID']],
    'raw' => '',
    'error' => null,
];
$missingProvider = new OutlineProvider($missingHttp);
$mRead = $missingProvider->read('https://knowledge.example.com', 'team-key', 'd-none');
expect('outline read missing id returns error', ($mRead['error'] ?? '') === 'read_failed');
$mCreate = $missingProvider->createDraft('https://knowledge.example.com', 'team-key', [
    'title' => 'T',
    'text' => 'B',
    'collection_id' => 'c1',
]);
expect('outline createDraft missing id returns error', ($mCreate['error'] ?? '') === 'create_failed');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All outline http checks passed\n";
