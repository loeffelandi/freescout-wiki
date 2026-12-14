<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;

$http = new FakeHttpTransport();
$http->responses['groups.list'] = [
    'status' => 200,
    'body' => [
        'ok' => true,
        'data' => [
            ['id' => 'g1', 'name' => 'HR'],
            ['id' => 'g2', 'name' => 'Support'],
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

$groups = $provider->listGroups('https://knowledge.example.com', 'admin-key');
expect('groups listed with admin key', count($groups) === 2 && $groups[0]['name'] === 'HR');
expect('groups call used admin key', $http->calls[0]['api_key'] === 'admin-key');
expect('groups endpoint', strpos($http->calls[0]['url'], '/api/groups.list') !== false);

$search = $provider->search('https://knowledge.example.com', 'team-key', 'leave');
expect('search hits', count($search['hits']) === 1 && $search['hits'][0]['id'] === 'd1');
expect('search used team key', $http->calls[1]['api_key'] === 'team-key');
expect('search endpoint', strpos($http->calls[1]['url'], '/api/documents.search') !== false);

// Admin key must not be used for search in this test path.
expect('admin key not reused for search', $http->calls[1]['api_key'] !== 'admin-key');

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

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All outline http checks passed\n";
