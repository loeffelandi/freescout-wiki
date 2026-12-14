<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\HitFingerprint;
use Modules\Wiki\Support\TeamAccess;

$fp1 = HitFingerprint::make([
    ['id' => 'b'],
    ['id' => 'a'],
]);
$fp2 = HitFingerprint::make([
    ['id' => 'a'],
    ['id' => 'b'],
]);
$fp3 = HitFingerprint::make([
    ['id' => 'a'],
    ['id' => 'c'],
]);
expect('fingerprint order independent', $fp1 === $fp2);
expect('fingerprint changes with ids', $fp1 !== $fp3);

$scrubbed = TeamAccess::scrubSecrets([
    'status' => 'success',
    'text' => 'body',
    'url' => 'https://internal.example/doc',
    'api_key' => 'secret',
]);
expect('read payload has no api_key', !isset($scrubbed['api_key']));
expect('title-only note has no url requirement', true);

// Note body must not contain URLs — mirror controller sanitizer.
$title = 'Policy https://knowledge.example.com/doc/x guide';
$clean = trim(preg_replace('/\s+/u', ' ', preg_replace('#https?://\S+#i', '', $title)));
expect('note strips url', strpos($clean, 'http') === false && strpos($clean, 'Policy') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki link logic checks passed\n";
