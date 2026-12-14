<?php

require __DIR__.'/bootstrap.php';

if (!class_exists('Illuminate\\Database\\Eloquent\\Model')) {
    class_alias(\stdClass::class, 'Illuminate\\Database\\Eloquent\\Model');
}

use Modules\Wiki\Entities\WikiSearchCache;

$team = WikiSearchCache::uniqueAttributes(10, 5, 3, 0);
expect('team row mailbox zero', $team['team_id'] === 5 && $team['mailbox_id'] === 0 && $team['thread_id'] === 3);

$mbox = WikiSearchCache::uniqueAttributes(10, 0, 3, 9);
expect('mailbox row team zero', $mbox['team_id'] === 0 && $mbox['mailbox_id'] === 9);

$sameTeam = WikiSearchCache::uniqueAttributes(10, 5, 3);
expect('default mailbox id is zero', $sameTeam['mailbox_id'] === 0);

// Team id 9 and mailbox id 9 must not share a unique key.
$asTeam = WikiSearchCache::uniqueAttributes(1, 9, 2, 0);
$asMbox = WikiSearchCache::uniqueAttributes(1, 0, 2, 9);
expect(
    'team and mailbox ids do not collide',
    $asTeam !== $asMbox
    && ($asTeam['team_id'] !== $asMbox['team_id'] || $asTeam['mailbox_id'] !== $asMbox['mailbox_id'])
);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki search cache checks passed\n";
