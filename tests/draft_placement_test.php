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
expect('text has customer', strpos($text, 'a@b.test') !== false);
expect('text has mail plain', strpos($text, 'Hello world') !== false);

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

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All draft placement checks passed\n";
