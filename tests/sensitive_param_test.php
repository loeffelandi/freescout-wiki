<?php

require __DIR__.'/bootstrap.php';

/**
 * @param string $apiKey
 */
function wiki_sensitive_boom(#[\SensitiveParameter] $apiKey)
{
    throw new RuntimeException('boom');
}

$secret = 'ol_api_SECRETVALUE123456';
$blob = '';
try {
    wiki_sensitive_boom($secret);
} catch (Throwable $e) {
    $blob = $e->getTraceAsString().json_encode($e->getTrace());
}
expect('trace hides api key', $blob !== '' && strpos($blob, 'ol_api_') === false && strpos($blob, 'SECRETVALUE') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All sensitive parameter checks passed\n";
