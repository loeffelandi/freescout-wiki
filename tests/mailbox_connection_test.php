<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\MailboxConnection;
use Modules\Wiki\Support\ProviderConfigs;
use Modules\Wiki\Support\TeamConnection;

class MetaMailbox
{
    public $id = 42;
    public $name = 'Support';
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

$box = new MetaMailbox();
$incomplete = MailboxConnection::save($box, [
    'provider_config_id' => $configId,
    'api_key' => '',
]);
expect('mailbox incomplete rejected', $incomplete === 'incomplete' && !$box->saved);

$ok = MailboxConnection::save($box, [
    'provider_config_id' => $configId,
    'api_key' => 'mbox-secret',
]);
expect('mailbox complete saved', $ok === true && $box->saved);
expect('mailbox key encrypted', $box->meta['wiki']['api_key'] === 'enc:mbox-secret');
expect('mailbox config id stored', $box->meta['wiki']['provider_config_id'] === $configId);

$loaded = MailboxConnection::get($box);
expect('mailbox key decrypted', $loaded['api_key'] === 'mbox-secret');
expect('mailbox provider from config', $loaded['provider'] === 'outline');
expect('mailbox base url from config', $loaded['base_url'] === 'https://knowledge.example.com');

$keep = MailboxConnection::save($box, [
    'provider_config_id' => $configId,
    'api_key' => '',
]);
expect('mailbox blank key keeps previous', $keep === true && MailboxConnection::get($box)['api_key'] === 'mbox-secret');

$createdB = ProviderConfigs::upsert([
    'label' => 'Outline B',
    'type' => 'outline',
    'base_url' => 'https://wiki-b.example.com',
], $registry);
$configIdB = $createdB['config']['id'];

$moveNoKey = MailboxConnection::save($box, [
    'provider_config_id' => $configIdB,
    'api_key' => '',
]);
expect('mailbox move to other config without key rejected', $moveNoKey === 'incomplete');
expect('mailbox keeps old config after rejected move', MailboxConnection::get($box)['provider_config_id'] === $configId && MailboxConnection::get($box)['api_key'] === 'mbox-secret');

$moveMasked = MailboxConnection::save($box, [
    'provider_config_id' => $configIdB,
    'api_key' => '********',
]);
expect('mailbox move with masked key rejected', $moveMasked === 'incomplete');
expect('mailbox test resolve blocks cross-config reuse', TeamConnection::resolveApiKeyForConfig('', MailboxConnection::get($box), $createdB['config']) === '');

$moveWithKey = MailboxConnection::save($box, [
    'provider_config_id' => $configIdB,
    'api_key' => 'mbox-secret-b',
]);
expect('mailbox move with explicit key succeeds', $moveWithKey === true && MailboxConnection::get($box)['provider_config_id'] === $configIdB && MailboxConnection::get($box)['api_key'] === 'mbox-secret-b');

$teamCtrlSrc = file_get_contents(dirname(__DIR__).'/Http/Controllers/WikiTeamController.php');
expect('test controller resolves mailbox fallback when config id empty', strpos($teamCtrlSrc, 'MailboxConnection::find($mailboxId)') !== false && strpos($teamCtrlSrc, 'TeamConnection::resolveApiKeyForConfig(') !== false);

$view = MailboxConnection::publicView(MailboxConnection::get($box));
expect('mailbox public view has no key', !empty($view['has_key']) && !array_key_exists('api_key', $view));

MailboxConnection::clear($box);
expect('mailbox cleared', MailboxConnection::get($box) === null && $box->meta['wiki'] === []);

// Same validation path as TeamConnection (delegation).
$urlKey = TeamConnection::save($box, [
    'provider_config_id' => $configId,
    'api_key' => 'https://evil.example/key',
]);
expect('mailbox url key rejected via shared save', $urlKey === 'key_looks_like_url');

ProviderConfigs::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All mailbox connection checks passed\n";
