<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\CustomerShareAction;
use Modules\Wiki\Support\DraftPlacement;
use Modules\Wiki\Support\MailboxConnection;
use Modules\Wiki\Support\TeamAccess;
use Modules\Wiki\Support\TeamConnection;
use Modules\Wiki\Support\WikiAskCacheStore;
use Modules\Wiki\Support\WikiAskRunner;

if (function_exists('ini_set')) {
    @ini_set('zend.exception_ignore_args', '0');
}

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

// Reflection check: every array/connection parameter carrying decrypted keys has #[SensitiveParameter].
$targets = [
    [WikiAskRunner::class, 'run', 'params'],
    [MailboxConnection::class, 'save', 'data'],
    [MailboxConnection::class, 'publicView', 'connection'],
    [TeamConnection::class, 'save', 'data'],
    [TeamConnection::class, 'publicView', 'connection'],
    [TeamAccess::class, 'searchConnections', 'connections'],
    [TeamAccess::class, 'readConnections', 'connections'],
    [TeamAccess::class, 'readFirst', 'connections'],
    [TeamAccess::class, 'readFirstFromConnections', 'connections'],
    [TeamAccess::class, 'normalizeConnectionRow', 'connection'],
    [DraftPlacement::class, 'capability', 'connection'],
    [CustomerShareAction::class, 'resolveForConnections', 'connections'],
];
foreach ($targets as $target) {
    list($class, $method, $paramName) = $target;
    $rm = new ReflectionMethod($class, $method);
    $found = false;
    foreach ($rm->getParameters() as $param) {
        if ($param->getName() === $paramName) {
            $attrs = $param->getAttributes(SensitiveParameter::class);
            $found = count($attrs) > 0;
            break;
        }
    }
    expect("SensitiveParameter on {$class}::{$method}(\${$paramName})", $found);
}

// Runtime trace check with zend.exception_ignore_args=0 on real Support methods.
$boomProvider = new class {
    public function hasWritableCollection($baseUrl, #[\SensitiveParameter] $apiKey)
    {
        throw new RuntimeException('provider boom');
    }
};
$capBlob = '';
try {
    DraftPlacement::capability([
        'team_id' => 1,
        'team_name' => 'IT',
        'draft_mode' => 'free',
        'api_key' => $secret,
    ], $boomProvider, 'https://wiki.example.com');
} catch (Throwable $e) {
    $capBlob = $e->getTraceAsString().json_encode($e->getTrace());
}
expect('DraftPlacement::capability trace hides api_key', $capBlob !== '' && strpos($capBlob, 'SECRETVALUE') === false);

WikiAskCacheStore::useMemory();
$boomHttp = new class implements \Modules\Wiki\Knowledge\HttpTransport {
    public function postJson($url, #[\SensitiveParameter] $apiKey, array $body, $authHeader = null)
    {
        return [
            'status' => 200,
            'body' => [
                'choices' => [['message' => ['content' => 'vpn reset']]],
            ],
            'raw' => '',
            'error' => null,
        ];
    }

    public function requestJson($method, $url, #[\SensitiveParameter] $authorizationHeader, $body = null)
    {
        return $this->postJson($url, '', is_array($body) ? $body : [], $authorizationHeader);
    }
};
$askBlob = '';
try {
    WikiAskRunner::run(10, 'scope-1', [
        'question' => 'VPN?',
        'endpoint' => 'https://ai.example.com/v1',
        'api_key' => $secret,
        'model' => 'gpt-4o-mini',
    ], $boomHttp, function () {
        throw new RuntimeException('search boom');
    });
} catch (Throwable $e) {
    $askBlob = $e->getTraceAsString().json_encode($e->getTrace());
}
WikiAskCacheStore::clearMemory();
expect('WikiAskRunner::run trace hides api_key', $askBlob !== '' && strpos($askBlob, 'SECRETVALUE') === false);

$shareBoom = new class extends \Modules\Wiki\Knowledge\Outline\OutlineProvider {
    public function findActiveShare($baseUrl, #[\SensitiveParameter] $apiKey, $documentId)
    {
        throw new RuntimeException('share boom');
    }
};
$reg = new ProviderRegistry();
$reg->register($shareBoom);
$shareBlob = '';
try {
    CustomerShareAction::resolveForConnections($reg, [[
        'team_id' => 1,
        'provider' => 'outline',
        'base_url' => 'https://wiki.example.com',
        'api_key' => $secret,
    ]], '', 'doc-1');
} catch (Throwable $e) {
    $shareBlob = $e->getTraceAsString().json_encode($e->getTrace());
}
expect('CustomerShareAction::resolveForConnections trace hides api_key', $shareBlob !== '' && strpos($shareBlob, 'SECRETVALUE') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All sensitive parameter checks passed\n";
