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

// HTML draft uses SimpleHtmlRenderer::fromHtml without fatal error
$htmlDraft = $p->createDraft('https://ex.atlassian.net/wiki', 'user@ex.com:token', [
    'title' => 'HTML Draft',
    'text' => '<p>Clean</p><script>evil()</script>',
    'content_format' => 'html',
    'collection_id' => '111',
    'parent_document_id' => null,
]);
expect('confluence html draft ok', ($htmlDraft['id'] ?? '') === '100');
$lastHtmlVal = (string) ($http->calls[count($http->calls) - 1]['body']['body']['value'] ?? '');
expect('confluence html draft stripped script', strpos($lastHtmlVal, '<p>Clean</p>') !== false && strpos($lastHtmlVal, '<script>') === false);

// CQL escaping: empty query skips HTTP; backslash + quote escaped safely
$callsBefore = count($http->calls);
$emptySearch = $p->search('https://ex.atlassian.net/wiki', 'user@ex.com:token', '   ');
expect('confluence empty search skips http', $emptySearch['hits'] === [] && $emptySearch['error'] === null && count($http->calls) === $callsBefore);

$p->search('https://ex.atlassian.net/wiki', 'user@ex.com:token', 'C:\path\"test\\');
$lastSearchUrl = (string) ($http->calls[count($http->calls) - 1]['url'] ?? '');
parse_str((string) parse_url($lastSearchUrl, PHP_URL_QUERY), $qs);
expect('confluence cql escapes backslash and quote', ($qs['cql'] ?? '') === 'type=page AND text~"C:\\\\path\\\\\\"test\\\\"');

// WebUI URL normalization: no /wiki/wiki duplicate and no missing slash
$http2 = new FakeHttpTransport();
$http2->responses['api/v2/pages/101'] = [
    'status' => 200,
    'body' => [
        'id' => '101',
        'title' => 'Prefixed',
        'body' => ['storage' => ['value' => '<p>X</p>']],
        '_links' => ['webui' => '/wiki/spaces/DEV/pages/101'],
    ],
    'raw' => '',
    'error' => null,
];
$http2->responses['api/v2/pages/102'] = [
    'status' => 200,
    'body' => [
        'id' => '102',
        'title' => 'NoSlash',
        'body' => ['storage' => ['value' => '<p>Y</p>']],
        '_links' => ['webui' => 'spaces/DEV/pages/102'],
    ],
    'raw' => '',
    'error' => null,
];
$http2->responses['api/v2/pages/missing-id'] = [
    'status' => 200,
    'body' => ['title' => 'Broken'],
    'raw' => '',
    'error' => null,
];
$p2 = new ConfluenceProvider($http2);
$r101 = $p2->read('https://ex.atlassian.net/wiki', 'u:t', '101');
expect('confluence webui avoids double /wiki/wiki', ($r101['url'] ?? '') === 'https://ex.atlassian.net/wiki/spaces/DEV/pages/101');
$r102 = $p2->read('https://ex.atlassian.net/wiki', 'u:t', '102');
expect('confluence webui adds missing slash', ($r102['url'] ?? '') === 'https://ex.atlassian.net/wiki/spaces/DEV/pages/102');
$rMissing = $p2->read('https://ex.atlassian.net/wiki', 'u:t', 'missing-id');
expect('confluence read missing id returns error', ($rMissing['error'] ?? '') === 'read_failed');

$html = $p->renderHtml('<p>Hi</p>');
expect('confluence render class separate', $p->readerCssClass() === 'wiki-provider-confluence' && strpos($html, 'Hi') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All confluence provider checks passed\n";
