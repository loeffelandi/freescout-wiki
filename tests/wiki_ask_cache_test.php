<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\WikiAskCacheStore;

WikiAskCacheStore::useMemory([]);

// Normalization and hash helpers.
expect(
    'question normalization ignores case and repeated whitespace',
    WikiAskCacheStore::requestHashForQuestion('  Wo   nutzen  Wir NGINX? ') === WikiAskCacheStore::requestHashForQuestion('wo nutzen wir nginx?')
);
expect(
    'distinct questions produce distinct request hashes',
    WikiAskCacheStore::requestHashForQuestion('Frage A') !== WikiAskCacheStore::requestHashForQuestion('Frage B')
);
expect(
    'ticket request hash depends on thread id',
    WikiAskCacheStore::requestHashForTicket(101) !== WikiAskCacheStore::requestHashForTicket(102)
);
expect(
    'scope hash ignores team id ordering and duplicates',
    WikiAskCacheStore::scopeHashForTeamIds([16, 15, 15]) === WikiAskCacheStore::scopeHashForTeamIds([15, 16])
);
expect(
    'different team sets get different scope hashes',
    WikiAskCacheStore::scopeHashForTeamIds([15]) !== WikiAskCacheStore::scopeHashForTeamIds([16])
);

$scopeIt = WikiAskCacheStore::scopeHashForTeamIds([15]);
$scopeHr = WikiAskCacheStore::scopeHashForTeamIds([16]);
$reqNginx = WikiAskCacheStore::requestHashForQuestion('Wo nutzen wir nginx?');
$reqTicket = WikiAskCacheStore::requestHashForTicket(500);

WikiAskCacheStore::setMemoryClock(1000);
$stored1 = WikiAskCacheStore::storeEntry(42, $scopeIt, $reqNginx, [
    'from_ticket' => false,
    'question' => 'Wo nutzen wir nginx?',
    'search_query' => 'nginx',
    'answer' => 'Auf dem Proxy.',
    'answer_html' => '<p>Auf dem Proxy.</p>',
    'sources' => [['id' => 'doc-1', 'title' => 'Proxy']],
]);
expect('stored entry has request key', ($stored1['key'] ?? '') === $reqNginx && ($stored1['answer'] ?? '') === 'Auf dem Proxy.');

WikiAskCacheStore::setMemoryClock(2000);
WikiAskCacheStore::storeEntry(42, $scopeIt, $reqTicket, [
    'from_ticket' => true,
    'thread_id' => 500,
    'search_query' => 'onboarding',
    'answer' => 'Ticket-Antwort',
    'answer_html' => '<p>Ticket-Antwort</p>',
    'sources' => [],
]);

$historyIt = WikiAskCacheStore::historyForScope(42, $scopeIt);
expect('history ordered newest first', count($historyIt) === 2 && ($historyIt[0]['key'] ?? '') === $reqTicket && ($historyIt[1]['key'] ?? '') === $reqNginx);

// Scope isolation: HR cannot see IT entries.
expect('hr scope sees no it history', WikiAskCacheStore::historyForScope(42, $scopeHr) === []);
expect('hr scope findMatch misses it key', WikiAskCacheStore::findMatch(42, $scopeHr, $reqNginx) === null);

// Upsert bumps timestamp and replaces content.
WikiAskCacheStore::setMemoryClock(3000);
$updated = WikiAskCacheStore::storeEntry(42, $scopeIt, $reqNginx, [
    'from_ticket' => false,
    'question' => 'Wo nutzen wir nginx?',
    'search_query' => 'nginx proxy',
    'answer' => 'Aktualisiert.',
    'answer_html' => '<p>Aktualisiert.</p>',
    'sources' => [],
]);
expect('upsert updated answer', ($updated['answer'] ?? '') === 'Aktualisiert.');
$historyAfterUpsert = WikiAskCacheStore::historyForScope(42, $scopeIt);
expect('upsert moves entry to top', count($historyAfterUpsert) === 2 && ($historyAfterUpsert[0]['key'] ?? '') === $reqNginx);

// Delete scoped: wrong scope or wrong conversation cannot delete.
expect('wrong scope delete returns false', WikiAskCacheStore::deleteForScope(42, $scopeHr, $reqNginx) === false);
expect('wrong conversation delete returns false', WikiAskCacheStore::deleteForScope(99, $scopeIt, $reqNginx) === false);
expect('valid delete removes only matching entry', WikiAskCacheStore::deleteForScope(42, $scopeIt, $reqNginx) === true);
expect('remaining history has ticket entry only', count(WikiAskCacheStore::historyForScope(42, $scopeIt)) === 1);

// Task 4.4: scopeHashForConnections incorporates provider_config_id / provider|base_url
$scopeCfgA = WikiAskCacheStore::scopeHashForConnections([
    ['team_id' => 15, 'mailbox_id' => 0, 'provider_config_id' => 'cfg-a', 'provider' => 'outline', 'base_url' => 'https://a.example'],
]);
$scopeCfgB = WikiAskCacheStore::scopeHashForConnections([
    ['team_id' => 15, 'mailbox_id' => 0, 'provider_config_id' => 'cfg-b', 'provider' => 'outline', 'base_url' => 'https://b.example'],
]);
$scopeCfgSameOrder = WikiAskCacheStore::scopeHashForConnections([
    ['team_id' => 0, 'mailbox_id' => 5, 'provider_config_id' => 'cfg-m'],
    ['team_id' => 15, 'mailbox_id' => 0, 'provider_config_id' => 'cfg-a'],
]);
$scopeCfgFlippedOrder = WikiAskCacheStore::scopeHashForConnections([
    ['team_id' => 15, 'mailbox_id' => 0, 'provider_config_id' => 'cfg-a'],
    ['team_id' => 0, 'mailbox_id' => 5, 'provider_config_id' => 'cfg-m'],
]);
expect('scope hash changes when provider config changes on same team', $scopeCfgA !== $scopeCfgB);
expect('scope hash is order independent for team + mailbox + config', $scopeCfgSameOrder === $scopeCfgFlippedOrder);

// Task 4.4: transient wiki search errors do NOT cache "nothing found"
WikiAskCacheStore::useMemory([]);
$okAiHttp = new \Modules\Wiki\Knowledge\Fake\FakeHttpTransport();
$okAiHttp->responses['chat/completions'] = [
    'status' => 200,
    'body' => ['choices' => [['message' => ['content' => 'vpn']]]],
    'raw' => '',
    'error' => null,
];
$transientRes = \Modules\Wiki\Support\WikiAskRunner::run(77, $scopeCfgA, [
    'question' => 'VPN timeout?',
    'endpoint' => 'https://ai.example/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $okAiHttp, function () {
    return ['hits' => [], 'errors' => [['team_id' => 15, 'error' => 'http_502']]];
});
expect('transient search error returns empty answer without caching entry', ($transientRes['status'] ?? '') === 'success' && !empty($transientRes['empty']) && array_key_exists('entry', $transientRes) && $transientRes['entry'] === null);
expect('transient search error wrote zero cache rows', WikiAskCacheStore::historyForScope(77, $scopeCfgA) === []);

$cleanEmptyRes = \Modules\Wiki\Support\WikiAskRunner::run(77, $scopeCfgA, [
    'question' => 'Truly missing topic?',
    'endpoint' => 'https://ai.example/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $okAiHttp, function () {
    return ['hits' => [], 'errors' => []];
});
expect('clean zero-hit search still caches entry', !empty($cleanEmptyRes['entry']) && count(WikiAskCacheStore::historyForScope(77, $scopeCfgA)) === 1);

WikiAskCacheStore::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki ask cache checks passed\n";
