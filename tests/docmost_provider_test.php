<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Docmost\DocmostProvider;
use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;

$http = new FakeHttpTransport();
$http->responses['users/me'] = [
    'status' => 200,
    'body' => ['success' => true, 'data' => ['user' => ['id' => 'u1']]],
    'raw' => '',
    'error' => null,
];
$http->responses['search'] = [
    'status' => 200,
    'body' => [
        'success' => true,
        'data' => [
            'items' => [
                [
                    'id' => 'p1',
                    'title' => 'Hello',
                    'highlight' => 'snip',
                    'space' => ['id' => 's1'],
                    'slugId' => 'hello',
                ],
            ],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$http->responses['pages/info'] = [
    'status' => 200,
    'body' => [
        'success' => true,
        'data' => [
            'id' => 'p1',
            'title' => 'Hello',
            'content' => '# Hi',
            'spaceId' => 's1',
            'slugId' => 'hello',
        ],
    ],
    'raw' => '',
    'error' => null,
];
$http->responses['shares/for-page'] = [
    'status' => 404,
    'body' => null,
    'raw' => '',
    'error' => null,
];
$http->responses['shares/create'] = [
    'status' => 200,
    'body' => [
        'success' => true,
        'data' => [
            'id' => 'sh1',
            'key' => 'abc',
            'searchIndexing' => false,
        ],
    ],
    'raw' => '',
    'error' => null,
];

$p = new DocmostProvider($http);
expect('docmost beta', $p->isBeta() === true);
expect('docmost no share expiry', $p->supportsShareExpiry() === false);
expect('docmost label', $p->label() === 'Docmost');
expect('docmost reader class', $p->readerCssClass() === 'wiki-provider-docmost');

$conn = $p->testConnection('https://wiki.example', 'dm_key');
expect('docmost connect ok', $conn['ok'] === true);

$search = $p->search('https://wiki.example', 'dm_key', 'hello');
expect('docmost search hit', count($search['hits']) === 1 && $search['hits'][0]['id'] === 'p1');

$read = $p->read('https://wiki.example', 'dm_key', 'p1');
expect('docmost read', ($read['title'] ?? '') === 'Hello' && ($read['text'] ?? '') === '# Hi');

$html = $p->renderHtml("**bold**\n<script>x</script>");
expect('docmost render no outline class needed', $p->readerCssClass() !== 'wiki-provider-outline');
expect('docmost render has content or escaped', $html !== '');

$share = $p->customerLink('https://wiki.example', 'dm_key', 'p1', []);
expect('docmost share url', ($share['url'] ?? '') === 'https://wiki.example/share/abc');
expect('docmost share no expiry', array_key_exists('expires_at', $share) && $share['expires_at'] === null);
expect('docmost share noindex', empty($share['allow_indexing']));

// Defensive missing id on HTTP 200 read
$httpMissing = new FakeHttpTransport();
$httpMissing->responses['pages/info'] = [
    'status' => 200,
    'body' => ['success' => true, 'data' => ['title' => 'No ID']],
    'raw' => '',
    'error' => null,
];
$pMissing = new DocmostProvider($httpMissing);
$missingRead = $pMissing->read('https://wiki.example', 'dm_key', 'p-missing');
expect('docmost read missing id returns error', ($missingRead['error'] ?? '') === 'read_failed');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All docmost provider checks passed\n";
