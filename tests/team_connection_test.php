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

// Plain-text roundtrip without Laravel encrypt in unit tests:
// TeamConnection encrypts via encrypt(); without Laravel we stub helpers.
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
    'group_id' => '',
    'api_key' => 'k',
]);
expect('incomplete rejected', $incomplete === 'incomplete' && !$user->saved);

$ok = TeamConnection::save($user, [
    'provider' => 'outline',
    'group_id' => 'g1',
    'group_name' => 'HR',
    'api_key' => 'secret-key',
]);
expect('complete saved', $ok === true && $user->saved);
expect('key encrypted at rest', $user->meta['wiki']['api_key'] === 'enc:secret-key');

$loaded = TeamConnection::get($user);
expect('key decrypted on read', $loaded['api_key'] === 'secret-key');
expect('provider kept', $loaded['provider'] === 'outline');

$keep = TeamConnection::save($user, [
    'provider' => 'outline',
    'group_id' => 'g1',
    'group_name' => 'HR',
    'api_key' => '',
]);
expect('blank key keeps previous', $keep === true && TeamConnection::get($user)['api_key'] === 'secret-key');

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All team connection checks passed\n";
