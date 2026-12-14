<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;
use Modules\Wiki\Knowledge\Fake\FakeProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\CustomerShare;
use Modules\Wiki\Support\CustomerShareAction;
use Modules\Wiki\Support\ShareSentMarker;

expect('default days', CustomerShare::validateDays(null) === 7);
expect('days 3 ok', CustomerShare::validateDays(3) === 3);
expect('days 1 ok', CustomerShare::validateDays(1) === 1);
expect('days 7 ok', CustomerShare::validateDays(7) === 7);
expect('days 0 rejected', CustomerShare::validateDays(0) === 'invalid_days');
expect('days 8 rejected', CustomerShare::validateDays(8) === 'invalid_days');
expect('days float rejected', CustomerShare::validateDays(3.5) === 'invalid_days');

expect('document ok', CustomerShare::assertDocument('doc-1') === true);
expect('empty document rejected', CustomerShare::assertDocument('') === 'missing_document');
expect('collection rejected', CustomerShare::assertDocument('col-1', 'collection') === 'collection_forbidden');

$provider = new FakeProvider();
$provider->canShare = true;

$lookup = CustomerShare::resolve($provider, 'https://wiki.example', 'k', 'doc-1', ['create' => false]);
expect('needs create when none', !empty($lookup['needs_create']) && empty($lookup['url']));

$created = CustomerShare::resolve($provider, 'https://wiki.example', 'k', 'doc-1', [
    'create' => true,
    'days' => 3,
]);
expect('created ok', !empty($created['ok']) && !empty($created['url']) && !empty($created['created']));
expect('created no index', empty($created['allow_indexing']));
expect('one share row', count($provider->shares) === 1);
$firstUrl = $created['url'];

// Active share reused unchanged (including if it were indexable).
$provider->shares[0]['allow_indexing'] = true;
$reuse = CustomerShare::resolve($provider, 'https://wiki.example', 'k', 'doc-1', ['create' => true, 'days' => 7]);
expect('reuse active url', $reuse['url'] === $firstUrl && empty($reuse['created']));
expect('reuse keeps indexing flag', !empty($reuse['allow_indexing']));
expect('still one share', count($provider->shares) === 1);

// Expired → treat as not public, create again (same share id/url rewritten).
$provider->shares[0]['expires_at'] = gmdate('Y-m-d\TH:i:s\Z', time() - 3600);
$provider->shares[0]['allow_indexing'] = false;
$again = CustomerShare::resolve($provider, 'https://wiki.example', 'k', 'doc-1', [
    'create' => true,
    'days' => 5,
]);
expect('after expiry rewrite same url', $again['url'] === $firstUrl && !empty($again['created']));
expect('still single share after rewrite', count($provider->shares) === 1);

$badDays = CustomerShare::resolve($provider, 'https://wiki.example', 'k', 'doc-2', [
    'create' => true,
    'days' => 0,
]);
expect('create rejects 0 days', ($badDays['error'] ?? '') === 'invalid_days');

$noShare = new FakeProvider();
$noShare->canShare = false;
$unsupported = CustomerShare::resolve($noShare, 'https://wiki.example', 'k', 'doc-1', ['create' => true, 'days' => 7]);
expect('unsupported provider', ($unsupported['error'] ?? '') === 'unsupported');

expect('body contains url', CustomerShare::bodyContainsUrl('<a href="'.$firstUrl.'">x</a>', $firstUrl));
expect('body missing url', !CustomerShare::bodyContainsUrl('<p>hi</p>', $firstUrl));

expect('document > 64 rejected', CustomerShare::assertDocument(str_repeat('a', 65)) === 'invalid_document');
$httpRes = CustomerShare::resolve($provider, 'http://wiki.example', 'k', 'doc-1', ['create' => false]);
expect('http base rejected', empty($httpRes['ok']) && ($httpRes['error'] ?? '') === 'invalid_base_url');

// Lookup errors must surface as errors, never needs_create.
$errHttp = new FakeHttpTransport();
$errHttp->responses['shares.info'] = ['status' => 403, 'body' => ['error' => 'forbidden'], 'raw' => '', 'error' => 'forbidden'];
$outlineErr = new OutlineProvider($errHttp);
$errRes = CustomerShare::resolve($outlineErr, 'https://wiki.example', 'ol_api_SECRET123456', 'doc-1', ['create' => false]);
expect('lookup error not swallowed', empty($errRes['ok']) && empty($errRes['needs_create']) && ($errRes['error'] ?? '') === 'forbidden');

// Outline customerLink explicitly disables indexing and child documents.
$okHttp = new FakeHttpTransport();
$okHttp->responses['shares.create'] = [
    'status' => 200,
    'body' => ['data' => ['id' => 'sh-1']],
    'raw' => '',
    'error' => null,
];
$okHttp->responses['shares.update'] = [
    'status' => 200,
    'body' => ['data' => ['id' => 'sh-1', 'url' => 'https://wiki.example/s/sh-1', 'allowIndexing' => false]],
    'raw' => '',
    'error' => null,
];
$outlineOk = new OutlineProvider($okHttp);
$createdOutline = $outlineOk->customerLink('https://wiki.example', 'ol_api_SECRET123456', 'doc-1', ['days' => 3]);
expect('outline share url', ($createdOutline['url'] ?? '') === 'https://wiki.example/s/sh-1');
$updateCall = $okHttp->calls[1]['body'] ?? [];
expect('outline update disables indexing', array_key_exists('allowIndexing', $updateCall) && $updateCall['allowIndexing'] === false);
expect('outline update disables children', array_key_exists('includeChildDocuments', $updateCall) && $updateCall['includeChildDocuments'] === false);

// Foreign share URL returned by provider is rejected.
$badUrlHttp = new FakeHttpTransport();
$badUrlHttp->responses['shares.info'] = [
    'status' => 200,
    'body' => ['data' => ['id' => 'sh-x', 'published' => true, 'url' => 'https://evil.example/s/sh-x']],
    'raw' => '',
    'error' => null,
];
$badUrlOutline = new OutlineProvider($badUrlHttp);
$badUrlRes = CustomerShare::resolve($badUrlOutline, 'https://wiki.example', 'k', 'doc-1', ['create' => false]);
expect('foreign share url rejected', empty($badUrlRes['ok']) && ($badUrlRes['error'] ?? '') === 'invalid_share_url');

// Multi-team fallback: first key gets 403, second key returns active share.
$multiHttp = new class extends FakeHttpTransport {
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body)
    {
        if ($apiKey === 'key-team-a') {
            return ['status' => 403, 'body' => ['error' => 'forbidden'], 'raw' => '', 'error' => 'forbidden'];
        }
        return [
            'status' => 200,
            'body' => ['data' => ['id' => 'sh-b', 'published' => true, 'url' => 'https://wiki.example/s/sh-b']],
            'raw' => '',
            'error' => null,
        ];
    }
};
$multiRegistry = new ProviderRegistry();
$multiRegistry->register(new OutlineProvider($multiHttp));
$multiRes = CustomerShareAction::resolveForConnections(
    $multiRegistry,
    [
        ['team_id' => 1, 'provider' => 'outline', 'api_key' => 'key-team-a'],
        ['team_id' => 2, 'provider' => 'outline', 'api_key' => 'key-team-b'],
    ],
    'https://wiki.example',
    'doc-b',
    ['create' => false]
);
expect('multi-team share fallback succeeds', !empty($multiRes['ok']) && ($multiRes['url'] ?? '') === 'https://wiki.example/s/sh-b' && ($multiRes['team_id'] ?? 0) === 2);

// ShareSentMarker ignores foreign domains and plain http, keeps same-origin https /s/ links.
$bodyHtml = '<p><a href="https://evil.example/s/abc123">x</a> <a href="http://wiki.example/s/def456">y</a> <a href="https://wiki.example/s/good789">z</a></p>';
$cands = ShareSentMarker::extractCandidates($bodyHtml, 'https://wiki.example', [
    ['provider' => 'outline', 'document_id' => 'd1', 'url' => 'https://evil.example/s/abc123', 'title' => 'Evil'],
    ['provider' => 'outline', 'document_id' => 'd2', 'url' => 'https://wiki.example/s/good789', 'title' => 'Good'],
]);
expect('extractCandidates keeps only same-origin https share', count($cands) === 1 && $cands[0]['url'] === 'https://wiki.example/s/good789');

// SensitiveParameter hides apiKey in CustomerShare::resolve stack trace.
$boomProvider = new class extends FakeProvider {
    public function findActiveShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId)
    {
        throw new \RuntimeException('share boom');
    }
};
$traceText = '';
try {
    CustomerShare::resolve($boomProvider, 'https://wiki.example', 'ol_api_CUSTOMER_SECRET_999', 'doc-1');
} catch (\RuntimeException $e) {
    $traceText = $e->getTraceAsString().json_encode($e->getTrace());
}
expect('CustomerShare::resolve hides apiKey in trace', strpos($traceText, 'ol_api_') === false && strpos($traceText, 'CUSTOMER_SECRET') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All customer share checks passed\n";
