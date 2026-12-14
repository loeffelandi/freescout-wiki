<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\ProviderConfigs;
use Modules\Wiki\Support\TeamConnection;

class MetaUser
{
    public $meta = [];
    public $saved = false;

    public function getMeta($key, $default = null)
    {
        return array_key_exists($key, $this->meta) ? $this->meta[$key] : $default;
    }

    public function setMeta($key, $value)
    {
        $this->meta[$key] = $value;
    }

    public function save()
    {
        $this->saved = true;
    }
}

if (!function_exists('encrypt')) {
    function encrypt($value)
    {
        return 'enc:'.$value;
    }
}
if (!function_exists('decrypt')) {
    function decrypt($value)
    {
        if (strpos((string) $value, 'enc:') === 0) {
            return substr($value, 4);
        }
        throw new RuntimeException('bad');
    }
}

ProviderConfigs::useMemory([]);
$registry = new ProviderRegistry();
$registry->register(new OutlineProvider());
$created = ProviderConfigs::upsert([
    'label' => 'Outline',
    'type' => 'outline',
    'base_url' => 'https://knowledge.example.com',
], $registry);
$configId = $created['config']['id'];

$user = new MetaUser();
$incomplete = TeamConnection::save($user, [
    'provider_config_id' => $configId,
    'api_key' => '',
]);
expect('incomplete rejected', $incomplete === 'incomplete' && !$user->saved);

$unknown = TeamConnection::save($user, [
    'provider_config_id' => 'missing',
    'api_key' => 'secret-key',
]);
expect('unknown config rejected', $unknown === 'unknown_provider_config');

$ok = TeamConnection::save($user, [
    'provider_config_id' => $configId,
    'api_key' => 'secret-key',
]);
expect('complete saved', $ok === true && $user->saved);
expect('key encrypted at rest', $user->meta['wiki']['api_key'] === 'enc:secret-key');
expect('config id stored', $user->meta['wiki']['provider_config_id'] === $configId);

$loaded = TeamConnection::get($user);
expect('key decrypted on read', $loaded['api_key'] === 'secret-key');
expect('provider type from config', $loaded['provider'] === 'outline');
expect('base url from config', $loaded['base_url'] === 'https://knowledge.example.com');

$keep = TeamConnection::save($user, [
    'provider_config_id' => $configId,
    'api_key' => '',
]);
expect('blank key keeps previous', $keep === true && TeamConnection::get($user)['api_key'] === 'secret-key');

$createdB = ProviderConfigs::upsert([
    'label' => 'Outline B',
    'type' => 'outline',
    'base_url' => 'https://wiki-b.example.com',
], $registry);
$configIdB = $createdB['config']['id'];

$switchBlank = TeamConnection::save($user, [
    'provider_config_id' => $configIdB,
    'api_key' => '',
]);
expect('switch config without new key rejected', $switchBlank === 'incomplete');
expect('switch reject keeps old config and key', TeamConnection::get($user)['provider_config_id'] === $configId && TeamConnection::get($user)['api_key'] === 'secret-key');

$switchMasked = TeamConnection::save($user, [
    'provider_config_id' => $configIdB,
    'api_key' => '********',
]);
expect('switch config with masked key rejected', $switchMasked === 'incomplete');
expect('test resolve blocks key reuse across configs', TeamConnection::resolveApiKeyForConfig('', TeamConnection::get($user), $createdB['config']) === '');
expect('test resolve blocks masked key reuse across configs', TeamConnection::resolveApiKeyForConfig('********', TeamConnection::get($user), $createdB['config']) === '');
expect('test resolve allows key reuse on same config', TeamConnection::resolveApiKeyForConfig('', TeamConnection::get($user), $created['config']) === 'secret-key');
expect('test resolve uses explicit new key on different config', TeamConnection::resolveApiKeyForConfig('new-key-b', TeamConnection::get($user), $createdB['config']) === 'new-key-b');

$switchWithKey = TeamConnection::save($user, [
    'provider_config_id' => $configIdB,
    'api_key' => 'new-key-b',
]);
expect('switch config with explicit new key succeeds', $switchWithKey === true && TeamConnection::get($user)['provider_config_id'] === $configIdB && TeamConnection::get($user)['api_key'] === 'new-key-b');

$user2 = new MetaUser();
$fixedOk = TeamConnection::save($user2, [
    'provider_config_id' => $configId,
    'api_key' => 'k',
    'draft_mode' => 'fixed',
    'draft_place_type' => 'collection',
    'draft_place_id' => 'col-1',
]);
expect('fixed with place saved', $fixedOk === true);
$fixed = TeamConnection::get($user2);
expect('fixed mode stored', $fixed['draft_mode'] === 'fixed' && $fixed['draft_place_id'] === 'col-1');

$fixedNoPlace = TeamConnection::save($user2, [
    'provider_config_id' => $configId,
    'api_key' => '',
    'draft_mode' => 'fixed',
    'draft_place_type' => 'collection',
    'draft_place_id' => '',
]);
expect('fixed without place rejected', $fixedNoPlace === 'fixed_requires_place');
expect('previous fixed kept after reject', TeamConnection::get($user2)['draft_place_id'] === 'col-1');

$freeOk = TeamConnection::save($user2, [
    'provider_config_id' => $configId,
    'api_key' => '',
    'draft_mode' => 'free',
]);
expect('free mode saved', $freeOk === true);
expect('free clears place', TeamConnection::get($user2)['draft_mode'] === 'free' && TeamConnection::get($user2)['draft_place_id'] === '');

$badMode = TeamConnection::save($user2, [
    'provider_config_id' => $configId,
    'api_key' => '',
    'draft_mode' => 'weird',
]);
expect('invalid mode rejected', $badMode === 'invalid_mode');

$view = TeamConnection::publicView(TeamConnection::get($user2));
expect('public view has mode without key', !empty($view['has_key']) && !array_key_exists('api_key', $view) && ($view['provider_config_id'] ?? '') === $configId);

$urlKey = TeamConnection::save($user2, [
    'provider_config_id' => $configId,
    'api_key' => 'https://evil.example/key',
]);
expect('url key rejected', $urlKey === 'key_looks_like_url');
expect('url key did not replace', TeamConnection::get($user2)['api_key'] === 'k');

$user2->meta['wiki']['api_key'] = 'plaintext-not-encrypted';
expect('plaintext key rejected', TeamConnection::get($user2) === null);

$user2->meta['wiki'] = [
    'provider_config_id' => $configId,
    'provider' => 'outline',
    'api_key' => 'enc:broken',
];
// decrypt of enc:broken works as 'broken' with our stub — use non-enc value that throws
$user2->meta['wiki']['api_key'] = 'not-encrypted';
expect('corrupt cipher rejected', TeamConnection::get($user2) === null);

ProviderConfigs::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All team connection checks passed\n";
