<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Confluence\ConfluenceProvider;
use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;

$http = new FakeHttpTransport();
$http->responses['api/v2/spaces'] = [
    'status' => 200,
    'body' => ['results' => [['id' => '111', 'name' => 'Dev']]],
    'raw' => '',
    'error' => null,
];
$http->responses['rest/api/search'] = [
    'status' => 200,
    'body' => [
        'results' => [
            [
                'excerpt' => 'snip',
                'content' => [
                    'id' => '99',
                    'title' => 'Page',
                    'space' => ['id' => '111'],
                    '_links' => ['webui' => '/spaces/DEV/pages/99'],
                ],
            ],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$http->responses['api/v2/pages/99'] = [
    'status' => 200,
    'body' => [
        'id' => '99',
        'title' => 'Page',
        'spaceId' => '111',
        'body' => [
            'export_view' => ['value' => '<p>Hello</p>'],
        ],
        '_links' => ['webui' => '/spaces/DEV/pages/99'],
    ],
    'raw' => '',
    'error' => null,
];
$http->responses['api/v2/pages'] = [
    'status' => 200,
    'body' => [
        'id' => '100',
        'title' => 'Draft',
        'status' => 'draft',
        '_links' => ['webui' => '/spaces/DEV/pages/100'],
    ],
    'raw' => '',
    'error' => null,
];

$p = new ConfluenceProvider($http);
expect('confluence beta', $p->isBeta() === true);
expect('confluence no share', $p->supportsCustomerLink() === false);
expect('confluence reader', $p->readerCssClass() === 'wiki-provider-confluence');

$conn = $p->testConnection('https://ex.atlassian.net/wiki', 'user@ex.com:token');
expect('confluence connect', $conn['ok'] === true);
expect('confluence basic auth', strpos($http->calls[0]['authorization'] ?? '', 'Basic ') === 0);

$search = $p->search('https://ex.atlassian.net/wiki', 'user@ex.com:token', 'Page');
expect('confluence search', count($search['hits']) === 1 && $search['hits'][0]['id'] === '99');

$read = $p->read('https://ex.atlassian.net/wiki', 'user@ex.com:token', '99');
expect('confluence read html', strpos($read['text'] ?? '', 'Hello') !== false);

$draft = $p->createDraft('https://ex.atlassian.net/wiki', 'user@ex.com:token', [
    'title' => 'Draft',
    'text' => 'body',
    'collection_id' => '111',
    'parent_document_id' => null,
]);
expect('confluence draft', ($draft['id'] ?? '') === '100');
expect('confluence draft post status', ($http->calls[count($http->calls) - 1]['body']['status'] ?? '') === 'draft');

$html = $p->renderHtml('<p>Hi</p>');
expect('confluence render class separate', $p->readerCssClass() === 'wiki-provider-confluence' && strpos($html, 'Hi') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All confluence provider checks passed\n";
