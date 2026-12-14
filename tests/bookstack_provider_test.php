<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\BookStack\BookStackProvider;
use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;

$http = new FakeHttpTransport();
$http->responses['https://wiki.example/api/pages?count=1'] = [
    'status' => 200,
    'body' => ['data' => [['id' => 1, 'name' => 'P']]],
    'raw' => '',
    'error' => null,
];
$http->responses['/api/search'] = [
    'status' => 200,
    'body' => [
        'data' => [
            [
                'id' => 10,
                'type' => 'page',
                'name' => 'Found',
                'book_id' => 2,
                'url' => 'https://wiki.example/books/b/page/found',
                'preview_html' => ['content' => '<p>hi</p>'],
            ],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$http->responses['/api/pages/10'] = [
    'status' => 200,
    'body' => [
        'id' => 10,
        'name' => 'Found',
        'markdown' => 'Hello **x**',
        'book_id' => 2,
        'url' => 'https://wiki.example/books/b/page/found',
    ],
    'raw' => '',
    'error' => null,
];

$p = new BookStackProvider($http);
expect('bookstack beta', $p->isBeta() === true);
expect('bookstack no customer link', $p->supportsCustomerLink() === false);
expect('bookstack reader', $p->readerCssClass() === 'wiki-provider-bookstack');

$conn = $p->testConnection('https://wiki.example', 'tid:tsecret');
expect('bookstack connect', $conn['ok'] === true);
expect('bookstack auth header', strpos($http->calls[0]['authorization'] ?? '', 'Token tid:tsecret') === 0);

$search = $p->search('https://wiki.example', 'tid:tsecret', 'found');
expect('bookstack search', count($search['hits']) === 1 && $search['hits'][0]['id'] === '10');

$read = $p->read('https://wiki.example', 'tid:tsecret', '10');
expect('bookstack read', ($read['title'] ?? '') === 'Found');

$link = $p->customerLink('https://wiki.example', 'tid:tsecret', '10', []);
expect('bookstack share unsupported', ($link['error'] ?? '') === 'unsupported');

$html = $p->renderHtml('<p>Hi<script>bad</script></p>');
expect('bookstack render', strpos($html, 'Hi') !== false);

// Chapter draft sends only chapter_id (no book_id: 0)
$http->responses['/api/chapters/7'] = [
    'status' => 200,
    'body' => ['id' => 7, 'name' => 'Chap'],
    'raw' => '',
    'error' => null,
];
$http->responses['/api/pages'] = [
    'status' => 200,
    'body' => ['id' => 55, 'name' => 'New Page', 'url' => 'https://wiki.example/books/b/page/new'],
    'raw' => '',
    'error' => null,
];
$chapDraft = $p->createDraft('https://wiki.example', 'tid:tsecret', [
    'title' => 'New Page',
    'text' => 'body',
    'collection_id' => 'chapter:7',
]);
expect('bookstack chapter draft ok', ($chapDraft['id'] ?? '') === '55');
$lastBody = $http->calls[count($http->calls) - 1]['body'] ?? [];
expect('bookstack chapter draft omits book_id', ($lastBody['chapter_id'] ?? 0) === 7 && !array_key_exists('book_id', $lastBody));

// Defensive missing id on HTTP 200 read
$http->responses['/api/pages/999'] = [
    'status' => 200,
    'body' => ['name' => 'No ID'],
    'raw' => '',
    'error' => null,
];
$missingRead = $p->read('https://wiki.example', 'tid:tsecret', '999');
expect('bookstack read missing id returns error', ($missingRead['error'] ?? '') === 'read_failed');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All bookstack provider checks passed\n";
