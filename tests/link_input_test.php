<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\LinkInput;

$known = ['outline' => 'Outline'];
$base = 'https://knowledge.example.com';

$badProvider = LinkInput::normalize('nope', 'doc-1', 'Title', '/doc/doc-1', $base, $known);
expect('unknown provider rejected', $badProvider === 'unknown_provider');

$emptyDoc = LinkInput::normalize('outline', '', 'Title', '/doc/x', $base, $known);
expect('empty document rejected', $emptyDoc === 'invalid_document');

$ok = LinkInput::normalize('outline', 'doc-1', 'Title', 'javascript:alert(1)', $base, $known);
expect('javascript url cleared', is_array($ok) && $ok['url'] === '' && $ok['document_id'] === 'doc-1');

$foreign = LinkInput::normalize('outline', 'doc-1', 'Title', 'https://evil.example/doc/doc-1', $base, $known);
expect('foreign url cleared', is_array($foreign) && $foreign['url'] === '');

$same = LinkInput::normalize('outline', 'doc-1', 'Title', 'https://knowledge.example.com/doc/doc-1', $base, $known);
expect('same origin kept', is_array($same) && $same['url'] === 'https://knowledge.example.com/doc/doc-1');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All link input checks passed\n";
