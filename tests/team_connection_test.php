<?php

require __DIR__.'/bootstrap.php';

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

$user = new MetaUser();
$incomplete = TeamConnection::save($user, [
    'provider' => 'outline',
    'api_key' => '',
]);
expect('incomplete rejected', $incomplete === 'incomplete' && !$user->saved);

$ok = TeamConnection::save($user, [
    'provider' => 'outline',
    'api_key' => 'secret-key',
]);
expect('complete saved', $ok === true && $user->saved);
expect('key encrypted at rest', $user->meta['wiki']['api_key'] === 'enc:secret-key');

$loaded = TeamConnection::get($user);
expect('key decrypted on read', $loaded['api_key'] === 'secret-key');
expect('provider kept', $loaded['provider'] === 'outline');

$keep = TeamConnection::save($user, [
    'provider' => 'outline',
    'api_key' => '',
]);
expect('blank key keeps previous', $keep === true && TeamConnection::get($user)['api_key'] === 'secret-key');

// Legacy meta with group fields still loads if provider+key present.
$user->meta['wiki'] = [
    'provider' => 'outline',
    'group_id' => 'g1',
    'group_name' => 'HR',
    'api_key' => 'enc:legacy-key',
];
$legacy = TeamConnection::get($user);
expect('legacy meta loads without group', $legacy['api_key'] === 'legacy-key' && $legacy['provider'] === 'outline');

$user2 = new MetaUser();
$fixedOk = TeamConnection::save($user2, [
    'provider' => 'outline',
    'api_key' => 'k',
    'draft_mode' => 'fixed',
    'draft_place_type' => 'collection',
    'draft_place_id' => 'col-1',
]);
expect('fixed with place saved', $fixedOk === true);
$fixed = TeamConnection::get($user2);
expect('fixed mode stored', $fixed['draft_mode'] === 'fixed' && $fixed['draft_place_id'] === 'col-1');

$fixedNoPlace = TeamConnection::save($user2, [
    'provider' => 'outline',
    'api_key' => '',
    'draft_mode' => 'fixed',
    'draft_place_type' => 'collection',
    'draft_place_id' => '',
]);
expect('fixed without place rejected', $fixedNoPlace === 'fixed_requires_place');
expect('previous fixed kept after reject', TeamConnection::get($user2)['draft_place_id'] === 'col-1');

$freeOk = TeamConnection::save($user2, [
    'provider' => 'outline',
    'api_key' => '',
    'draft_mode' => 'free',
    'draft_place_type' => 'collection',
    'draft_place_id' => 'ignored',
]);
expect('free mode saved', $freeOk === true);
$free = TeamConnection::get($user2);
expect('free clears place', $free['draft_mode'] === 'free' && $free['draft_place_id'] === '');

$badMode = TeamConnection::save($user2, [
    'provider' => 'outline',
    'api_key' => '',
    'draft_mode' => 'maybe',
]);
expect('invalid mode rejected', $badMode === 'invalid_mode');

$view = TeamConnection::publicView(TeamConnection::get($user2));
expect('public view has mode without key', $view['draft_mode'] === 'free' && !isset($view['api_key']));

$urlKey = TeamConnection::save($user2, [
    'provider' => 'outline',
    'api_key' => 'https://knowledge.example.com',
]);
expect('url key rejected', $urlKey === 'key_looks_like_url');
expect('url key did not replace', TeamConnection::get($user2)['api_key'] === 'k');

$plain = new MetaUser();
$plain->meta['wiki'] = [
    'provider' => 'outline',
    'api_key' => 'ol_api_plaintext',
];
expect('plaintext key rejected', TeamConnection::get($plain) === null);

$corrupt = new MetaUser();
$corrupt->meta['wiki'] = [
    'provider' => 'outline',
    'api_key' => 'not-a-cipher',
];
expect('corrupt cipher rejected', TeamConnection::get($corrupt) === null);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All team connection checks passed\n";
