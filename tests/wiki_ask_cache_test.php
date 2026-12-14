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

WikiAskCacheStore::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki ask cache checks passed\n";
