<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\WikiRetention;

$seen = [];
$count = WikiRetention::forgetConversationIds([0, '5', 5, -1], function ($ids) use (&$seen) {
    $seen = $ids;
});
expect('forget calls deleter once per id', $count === 1 && $seen === [5]);
expect('empty ids do nothing', WikiRetention::forgetConversationIds([0, '', null]) === 0);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki retention checks passed\n";
