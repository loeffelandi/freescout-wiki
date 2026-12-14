<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\ProviderConfigs;

ProviderConfigs::useMemory([]);
$registry = new ProviderRegistry();
$registry->register(new OutlineProvider());

$badHttp = ProviderConfigs::upsert([
    'label' => 'Bad',
    'type' => 'outline',
    'base_url' => 'http://knowledge.example.com',
], $registry);
expect('http rejected', empty($badHttp['ok']) && ($badHttp['error'] ?? '') === 'invalid_base_url');

$badType = ProviderConfigs::upsert([
    'label' => 'Bad',
    'type' => 'nope',
    'base_url' => 'https://knowledge.example.com',
], $registry);
expect('unknown type rejected', empty($badType['ok']) && ($badType['error'] ?? '') === 'unknown_type');

$ok = ProviderConfigs::upsert([
    'label' => 'Main Outline',
    'type' => 'outline',
    'base_url' => 'https://knowledge.example.com/',
], $registry);
expect('upsert ok', !empty($ok['ok']) && !empty($ok['config']['id']));
$configId = $ok['config']['id'];
expect('trailing slash stripped', $ok['config']['base_url'] === 'https://knowledge.example.com');
expect('listed', count(ProviderConfigs::all()) === 1);
expect('get by id', (ProviderConfigs::get($configId)['label'] ?? '') === 'Main Outline');

$ok2 = ProviderConfigs::upsert([
    'label' => 'Second',
    'type' => 'outline',
    'base_url' => 'https://wiki-b.example.com',
], $registry);
expect('second ok', !empty($ok2['ok']));
expect('two configs', count(ProviderConfigs::all()) === 2);

$delBlocked = ProviderConfigs::delete($configId, function () {
    return 2;
});
expect('delete in use blocked', $delBlocked === 'in_use');
expect('still two after blocked delete', count(ProviderConfigs::all()) === 2);

$delOk = ProviderConfigs::delete($configId, function () {
    return 0;
});
expect('delete ok', $delOk === true);
expect('one left', count(ProviderConfigs::all()) === 1);

// Migration
ProviderConfigs::useMemory([]);
$teams = [];
$teamA = new class {
    public $meta = [
        'wiki' => [
            'provider' => 'outline',
            'api_key' => 'enc:x',
        ],
    ];
    public $saved = 0;

    public function getMeta($k)
    {
        return $this->meta[$k] ?? null;
    }

    public function setMeta($k, $v)
    {
        $this->meta[$k] = $v;
    }

    public function save()
    {
        $this->saved++;
    }
};
$teams[] = $teamA;
$mig = ProviderConfigs::migrateFromLegacy(
    $registry,
    function () use ($teams) {
        return $teams;
    },
    function () {
        return 'https://knowledge.example.com';
    }
);
expect('migration created', ($mig['created'] ?? 0) >= 1);
expect('migration updated team', ($mig['updated_teams'] ?? 0) === 1);
expect('team has config id', !empty($teamA->meta['wiki']['provider_config_id']));
$boundId = $teamA->meta['wiki']['provider_config_id'];
$teamA->meta['wiki']['provider_config_id'] = 'missing-config';
$rebind = ProviderConfigs::migrateFromLegacy(
    $registry,
    function () use ($teams) {
        return $teams;
    },
    function () {
        return 'https://knowledge.example.com';
    }
);
expect('stale team rebound', ($rebind['updated_teams'] ?? 0) === 1);
expect('stale id replaced', ($teamA->meta['wiki']['provider_config_id'] ?? '') === $boundId);

$mig2 = ProviderConfigs::migrateFromLegacy($registry, function () {
    return [];
}, function () {
    return 'https://knowledge.example.com';
});
expect('second migration no-op', ($mig2['created'] ?? -1) === 0);

// Mailbox references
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
$mboxCfg = ProviderConfigs::upsert([
    'label' => 'Mbox Outline',
    'type' => 'outline',
    'base_url' => 'https://knowledge.example.com',
], $registry);
$mboxConfigId = $mboxCfg['config']['id'];
$otherCfg = ProviderConfigs::upsert([
    'label' => 'Other',
    'type' => 'outline',
    'base_url' => 'https://other.example.com',
], $registry);
$otherId = $otherCfg['config']['id'];

$boxBound = new class {
    public $id = 7;
    public $name = 'Support';
    public $meta = [];

    public function getMeta($k)
    {
        return $this->meta[$k] ?? null;
    }

    public function setMeta($k, $v)
    {
        $this->meta[$k] = $v;
    }

    public function save()
    {
    }
};
$boxBound->meta['wiki'] = [
    'provider_config_id' => $mboxConfigId,
    'provider' => 'outline',
    'api_key' => 'enc:mbox-key',
];
$boxFree = new class {
    public $id = 8;
    public $name = 'Sales';
    public $meta = [];

    public function getMeta($k)
    {
        return $this->meta[$k] ?? null;
    }

    public function setMeta($k, $v)
    {
        $this->meta[$k] = $v;
    }

    public function save()
    {
    }
};
$loader = function () use ($boxBound, $boxFree) {
    return [$boxBound, $boxFree];
};

$listed = ProviderConfigs::mailboxesForConfig($mboxConfigId, $loader);
expect('mailbox listed for config', count($listed) === 1 && (int) $listed[0]['id'] === 7);
expect('mailbox ref count', ProviderConfigs::countMailboxReferences($mboxConfigId, $loader) === 1);

$attachable = ProviderConfigs::attachableMailboxes($mboxConfigId, $loader);
expect('bound mailbox not attachable', count($attachable) === 1 && (int) $attachable[0]['id'] === 8);

$delMbox = ProviderConfigs::delete($mboxConfigId, function () use ($mboxConfigId, $loader) {
    return ProviderConfigs::countMailboxReferences($mboxConfigId, $loader);
});
expect('delete blocked by mailbox', $delMbox === 'in_use');

// Rebind mailbox to other config (umhängen)
$boxBound->meta['wiki']['provider_config_id'] = $otherId;
$afterMove = ProviderConfigs::mailboxesForConfig($mboxConfigId, $loader);
expect('mailbox moved off config', count($afterMove) === 0);
$onOther = ProviderConfigs::mailboxesForConfig($otherId, $loader);
expect('mailbox on other config', count($onOther) === 1);

ProviderConfigs::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All provider configs checks passed\n";
