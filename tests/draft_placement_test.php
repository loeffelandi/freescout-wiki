<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeProvider;
use Modules\Wiki\Support\DraftPlacement;

$normFixed = DraftPlacement::normalize('fixed', 'collection', 'c1');
expect('normalize fixed', is_array($normFixed) && $normFixed['mode'] === 'fixed' && $normFixed['place_id'] === 'c1');

$normFree = DraftPlacement::normalize('free', 'collection', 'c1');
expect('normalize free clears place', is_array($normFree) && $normFree['place_id'] === '');

expect('fixed without place', DraftPlacement::normalize('fixed', 'collection', '') === 'fixed_requires_place');
expect('invalid mode', DraftPlacement::normalize('other', '', '') === 'invalid_mode');

$long = str_repeat('a', 120);
$title = DraftPlacement::draftTitle('Re: '.$long);
expect('title max 100', strlen($title) === 100);
expect('title strips Re', strpos($title, 'Re:') === false);

$text = DraftPlacement::draftText('https://help.example/conv/1', 'a@b.test', '<p>Hello <b>world</b></p>');
expect('text has ticket', strpos($text, 'https://help.example/conv/1') !== false);
expect('text has markdown ticket link', strpos($text, '[https://help.example/conv/1](https://help.example/conv/1)') !== false);
expect('text has customer', strpos($text, 'a@b.test') !== false);
expect('text has mail plain', strpos($text, 'Hello world') !== false);
expect('text quotes customer mail', strpos($text, '> Hello world') !== false);

$tableHtml = "<style>body{color:red}</style><table><tr>\n        <td>Geprüft</td>\n        <td>7 Dienste</td>\n      </tr><tr>\n        <td>Ergebnis</td>\n        <td>Alles in Ordnung</td>\n      </tr></table>";
$tableText = DraftPlacement::draftText('https://help.example/conv/2', 'noreply@example.test', $tableHtml);
expect('table strips style block', strpos($tableText, 'color:red') === false);
expect('table separates cells', strpos($tableText, '> Geprüft | 7 Dienste') !== false);
expect('table strips 4-space code indentation', preg_match('/^ {4}/m', $tableText) === 0);

expect('outline editor spec is outline_gfm markdown', (new \Modules\Wiki\Knowledge\Outline\OutlineProvider(new \Modules\Wiki\Knowledge\Fake\FakeHttpTransport()))->draftEditorSpec()['flavor'] === 'outline_gfm');
expect('confluence editor spec is confluence_storage html', (new \Modules\Wiki\Knowledge\Confluence\ConfluenceProvider(new \Modules\Wiki\Knowledge\Fake\FakeHttpTransport()))->draftEditorSpec()['flavor'] === 'confluence_storage');

$provider = new FakeProvider();
$provider->writablePlaces['collection:c-write'] = true;
$provider->writablePlaces['collection:c-read'] = false;
$provider->writableNodes = [
    ['id' => 'c-write', 'parent_id' => null, 'title' => 'Writeable', 'type' => 'collection'],
];

$fixedWrite = DraftPlacement::capability([
    'team_id' => 1,
    'team_name' => 'A',
    'api_key' => 'k',
    'draft_mode' => 'fixed',
    'draft_place_type' => 'collection',
    'draft_place_id' => 'c-write',
], $provider, 'https://wiki.example');
expect('fixed with write can create', $fixedWrite['can_create'] === true && $fixedWrite['block_reason'] === null);

$fixedNoWrite = DraftPlacement::capability([
    'team_id' => 1,
    'team_name' => 'A',
    'api_key' => 'k',
    'draft_mode' => 'fixed',
    'draft_place_type' => 'collection',
    'draft_place_id' => 'c-read',
], $provider, 'https://wiki.example');
expect('fixed without write blocked', $fixedNoWrite['can_create'] === false && $fixedNoWrite['block_reason'] === 'no_write');

$fixedNoPlace = DraftPlacement::capability([
    'team_id' => 1,
    'team_name' => 'A',
    'api_key' => 'k',
    'draft_mode' => 'fixed',
    'draft_place_type' => '',
    'draft_place_id' => '',
], $provider, 'https://wiki.example');
expect('fixed without place blocked', $fixedNoPlace['block_reason'] === 'no_place');

$freeOk = DraftPlacement::capability([
    'team_id' => 2,
    'team_name' => 'B',
    'api_key' => 'k',
    'draft_mode' => 'free',
    'draft_place_type' => '',
    'draft_place_id' => '',
], $provider, 'https://wiki.example');
expect('free with nodes can create', $freeOk['can_create'] === true);
expect('free capability skips document tree', $provider->treeCalls === 0 && $provider->writableCollectionCalls === 1);

$emptyProvider = new FakeProvider();
$freeEmpty = DraftPlacement::capability([
    'team_id' => 2,
    'team_name' => 'B',
    'api_key' => 'k',
    'draft_mode' => 'free',
], $emptyProvider, 'https://wiki.example');
expect('free without nodes blocked', $freeEmpty['can_create'] === false && $freeEmpty['block_reason'] === 'no_write');

$created = $provider->createDraft('https://wiki.example', 'k', [
    'title' => $title,
    'text' => $text,
    'collection_id' => 'c-write',
    'parent_document_id' => null,
]);
expect('draft created unpublished', isset($created['id']) && $provider->createdDrafts[0]['publish'] === false);
expect('draft title truncated', strlen($provider->createdDrafts[0]['title']) <= 100);

// Outline collection write permission comes from policies[].abilities.createDocument, not just workspace permission.
$policyHttp = new \Modules\Wiki\Knowledge\Fake\FakeHttpTransport();
$policyHttp->responses['collections.list'] = [
    'status' => 200,
    'body' => [
        'ok' => true,
        'data' => [
            ['id' => 'c-ro', 'name' => 'General', 'permission' => 'read'],
            ['id' => 'c-it', 'name' => 'IT', 'permission' => 'read'],
            ['id' => 'c-hr', 'name' => 'HR', 'permission' => null],
        ],
        'policies' => [
            ['id' => 'c-ro', 'abilities' => ['createDocument' => false, 'updateDocument' => false]],
            ['id' => 'c-it', 'abilities' => ['createDocument' => ['g-it'], 'updateDocument' => ['g-it']]],
            ['id' => 'c-hr', 'abilities' => ['createDocument' => ['g-hr'], 'updateDocument' => ['g-hr']]],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$policyHttp->responses['collections.documents'] = [
    'status' => 200,
    'body' => [
        'ok' => true,
        'data' => [
            [
                'id' => 'd-top',
                'title' => 'Top',
                'children' => [
                    ['id' => 'd-child', 'title' => 'Child', 'children' => []],
                ],
            ],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$policyHttp->responses['documents.list'] = [
    'status' => 200,
    'body' => ['ok' => true, 'data' => []],
    'raw' => '',
    'error' => null,
];
$policyHttp->responses['collections.info'] = [
    'status' => 200,
    'body' => [
        'ok' => true,
        'data' => ['id' => 'c-it', 'name' => 'IT', 'permission' => 'read'],
        'policies' => [
            ['id' => 'c-it', 'abilities' => ['createDocument' => ['g-it']]],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$policyOutline = new \Modules\Wiki\Knowledge\Outline\OutlineProvider($policyHttp);
expect('outline hasWritableCollection uses policy', $policyOutline->hasWritableCollection('https://wiki.example', 'k') === true);
$treeRes = $policyOutline->writableTree('https://wiki.example', 'k');
$colIds = array_values(array_map(function ($n) {
    return $n['id'];
}, array_filter($treeRes['nodes'], function ($n) {
    return $n['type'] === 'collection';
})));
expect('outline writableTree keeps policy-writable collections only', $colIds === ['c-it', 'c-hr']);
$childNode = null;
foreach ($treeRes['nodes'] as $n) {
    if ($n['id'] === 'd-child') {
        $childNode = $n;
        break;
    }
}
expect('outline writableTree preserves nested parent_id', $childNode !== null && $childNode['parent_id'] === 'd-top');
expect('outline canWritePlace uses policy', $policyOutline->canWritePlace('https://wiki.example', 'k', 'collection', 'c-it') === true);

$policyHttp->responses['documents.create'] = [
    'status' => 200,
    'body' => ['ok' => true, 'data' => ['id' => 'new-1', 'title' => 'Pub', 'url' => '/doc/new-1']],
    'raw' => '',
    'error' => null,
];
$policyOutline->createDraft('https://wiki.example', 'k', [
    'title' => 'Pub',
    'text' => 'Body',
    'collection_id' => 'c-it',
    'parent_document_id' => null,
    'publish' => true,
]);
$lastCreate = $policyHttp->calls[count($policyHttp->calls) - 1];
expect('outline createDraft honors publish=true', !empty($lastCreate['body']['publish']));

$policyOutline->createDraft('https://wiki.example', 'k', [
    'title' => 'Unpub',
    'text' => 'Body',
    'collection_id' => 'c-it',
    'parent_document_id' => null,
]);
$lastCreate2 = $policyHttp->calls[count($policyHttp->calls) - 1];
expect('outline createDraft defaults publish=false', isset($lastCreate2['body']['publish']) && $lastCreate2['body']['publish'] === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All draft placement checks passed\n";
