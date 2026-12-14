<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\HitFingerprint;
use Modules\Wiki\Support\OutlineUrl;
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

$title = 'Policy https://knowledge.example.com/doc/x guide';
$clean = trim(preg_replace('/\s+/u', ' ', preg_replace('#https?://\S+#i', '', $title)));
expect('note strips url from title', strpos($clean, 'http') === false && strpos($clean, 'Policy') !== false);

$href = OutlineUrl::noteHref('outline', 16, 'c45d8eb8-0256-4348-9966-5a73f29ff23b');
expect('note href is hash deep link', strpos($href, '#wiki-doc/') === 0 && strpos($href, 'http') === false);
$parsed = OutlineUrl::parseNoteHref($href);
expect('note href parses', $parsed && $parsed['provider'] === 'outline' && $parsed['team_id'] === 16 && $parsed['document_id'] === 'c45d8eb8-0256-4348-9966-5a73f29ff23b');

$abs = OutlineUrl::absolute('https://knowledge.example.com/', '/doc/abc', 'abc');
expect('absolute outline url', $abs === 'https://knowledge.example.com/doc/abc');
$abs2 = OutlineUrl::absolute('https://knowledge.example.com', 'https://knowledge.example.com/doc/abc', 'abc');
expect('keeps absolute outline url', $abs2 === 'https://knowledge.example.com/doc/abc');
$foreign = OutlineUrl::absolute('https://knowledge.example.com', 'https://evil.example/doc/abc', 'abc');
expect('foreign origin falls back to base doc', $foreign === 'https://knowledge.example.com/doc/abc');
$js = OutlineUrl::absolute('https://knowledge.example.com', 'javascript:alert(1)', 'abc');
expect('javascript url dropped', strpos($js, 'javascript:') === false);
$stored = OutlineUrl::sanitizeStoredUrl('https://knowledge.example.com', 'javascript:alert(1)');
expect('stored javascript cleared', $stored === '');
$storedForeign = OutlineUrl::sanitizeStoredUrl('https://knowledge.example.com', 'https://evil.example/doc/abc');
expect('stored foreign origin cleared', $storedForeign === '');
$storedSame = OutlineUrl::sanitizeStoredUrl('https://knowledge.example.com', 'https://knowledge.example.com/doc/abc');
expect('stored same origin kept', $storedSame === 'https://knowledge.example.com/doc/abc');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki link logic checks passed\n";
