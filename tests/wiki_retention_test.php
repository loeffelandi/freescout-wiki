<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\WikiAskCacheStore;
use Modules\Wiki\Support\WikiRetention;

$seen = [];
$count = WikiRetention::forgetConversationIds([0, '5', 5, -1], function ($ids) use (&$seen) {
    $seen = $ids;
});
expect('forget calls deleter once per id', $count === 1 && $seen === [5]);
expect('empty ids do nothing', WikiRetention::forgetConversationIds([0, '', null]) === 0);

$scope = WikiAskCacheStore::scopeHashForTeamIds([15]);
WikiAskCacheStore::useMemory([
    [
        'conversation_id' => 77,
        'scope_hash' => $scope,
        'request_hash' => 'req-1',
        'answer' => 'Antwort 77',
    ],
    [
        'conversation_id' => 88,
        'scope_hash' => $scope,
        'request_hash' => 'req-2',
        'answer' => 'Antwort 88',
    ],
]);
WikiAskCacheStore::forgetConversationIds([77]);
expect('ask cache removed for deleted conversation', WikiAskCacheStore::historyForScope(77, $scope) === []);
expect('ask cache kept for other conversation', count(WikiAskCacheStore::historyForScope(88, $scope)) === 1);
WikiAskCacheStore::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki retention checks passed\n";
