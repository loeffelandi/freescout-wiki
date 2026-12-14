<?php

require __DIR__.'/bootstrap.php';

$root = dirname(__DIR__);
$manifest = json_decode((string) file_get_contents($root.'/module.json'), true);
expect('module json parses', is_array($manifest));
expect('health command is wiki:health', ($manifest['healthCommand'] ?? '') === 'wiki:health');
expect('version url is plain text', strpos((string) ($manifest['latestVersionUrl'] ?? ''), 'version.txt') !== false);
expect('zip url is Wiki.zip', substr((string) ($manifest['latestVersionZipUrl'] ?? ''), -8) === 'Wiki.zip');
expect('sha256sums url is set', strpos((string) ($manifest['sha256sumsUrl'] ?? ''), 'SHA256SUMS') !== false);
expect(
    'migrations declared backward compatible',
    ($manifest['updateGuard']['migrations'] ?? '') === 'backward-compatible'
);
expect(
    'version.txt matches module.json',
    trim((string) file_get_contents($root.'/version.txt')) === (string) ($manifest['version'] ?? '')
);

$interop = json_decode((string) file_get_contents($root.'/interop.json'), true);
expect('interop project id', ($interop['project']['id'] ?? '') === 'wiki-connector');
expect('interop freescout range', !empty($interop['compatibility']['freescout']));
expect('interop php range', !empty($interop['compatibility']['php']));
$teams = $interop['compatibility']['projects']['teams'] ?? [];
expect(
    'teams is optional',
    ($teams['relationship'] ?? '') === 'optional_integration' && empty($teams['required']) && ($teams['module'] ?? '') === 'Teams'
);

$health = (string) file_get_contents($root.'/Console/HealthCommand.php');
expect('health accepts json', strpos($health, '{--json') !== false);
expect('health names the module', strpos($health, 'Wiki Connector') !== false);
expect('health checks interop id', strpos($health, 'wiki-connector') !== false);
expect('health does not call the network', strpos($health, 'curl_') === false && strpos($health, 'file_get_contents(\'http') === false);

$provider = (string) file_get_contents($root.'/Providers/WikiServiceProvider.php');
expect('service provider registers health', strpos($provider, 'HealthCommand::class') !== false);

$sum = (string) file_get_contents($root.'/scripts/sha256sums.sh');
expect('sha256sums script requires Wiki.zip', strpos($sum, 'Wiki.zip') !== false && strpos($sum, 'sha256sum') !== false);

$workflow = (string) file_get_contents($root.'/.github/workflows/sha256sums.yml');
expect('workflow hashes Wiki.zip', strpos($workflow, 'Wiki.zip') !== false && strpos($workflow, 'SHA256SUMS') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All update guard checks passed\n";
