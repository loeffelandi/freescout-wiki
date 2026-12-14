<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Named provider entries: label + registry type + HTTPS base URL.
 * Stored as JSON in Option wiki.provider_configs.
 */
class ProviderConfigs
{
    const OPTION_KEY = 'wiki.provider_configs';

    /** @var array|null in-memory store for unit tests */
    protected static $memory = null;

    /**
     * @param array|null $rows null clears override
     * @return void
     */
    public static function useMemory($rows = [])
    {
        self::$memory = is_array($rows) ? $rows : [];
    }

    /**
     * @return void
     */
    public static function clearMemory()
    {
        self::$memory = null;
    }

    /**
     * @return array<int, array{id:string,label:string,type:string,base_url:string}>
     */
    public static function all()
    {
        if (self::$memory !== null) {
            $decoded = self::$memory;
        } else {
            $raw = class_exists('\Option') ? \Option::get(self::OPTION_KEY, '') : '';
            if (is_array($raw)) {
                $decoded = $raw;
            } elseif (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
            } else {
                $decoded = [];
            }
        }
        if (!is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $normalized = self::normalizeRow($row);
            if ($normalized !== null) {
                $out[] = $normalized;
            }
        }

        return $out;
    }

    /**
     * @param string $id
     * @return array{id:string,label:string,type:string,base_url:string}|null
     */
    public static function get($id)
    {
        $id = trim((string) $id);
        if ($id === '') {
            return null;
        }
        foreach (self::all() as $row) {
            if ($row['id'] === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Choices for team dropdown: id => "Label (Type)".
     *
     * @param ProviderRegistry|null $registry
     * @return array<string, string>
     */
    public static function choices(?ProviderRegistry $registry = null)
    {
        $out = [];
        foreach (self::all() as $row) {
            $label = $row['label'];
            if ($registry) {
                $p = $registry->get($row['type']);
                if ($p && method_exists($p, 'isBeta') && $p->isBeta()) {
                    $label .= ' (Beta)';
                }
            }
            $out[$row['id']] = $label;
        }

        return $out;
    }

    /**
     * @param array{id?:string,label:string,type:string,base_url:string} $data
     * @param ProviderRegistry|null $registry
     * @return array{ok:true,config:array}|array{ok:false,error:string}
     */
    public static function upsert(array $data, ?ProviderRegistry $registry = null)
    {
        $label = trim((string) ($data['label'] ?? ''));
        $type = strtolower(trim((string) ($data['type'] ?? '')));
        $baseUrl = trim((string) ($data['base_url'] ?? ''));
        $id = trim((string) ($data['id'] ?? ''));

        if ($label === '') {
            return ['ok' => false, 'error' => 'missing_label'];
        }
        if ($type === '' || $type === 'fake') {
            return ['ok' => false, 'error' => 'invalid_type'];
        }
        if ($registry && !$registry->get($type)) {
            return ['ok' => false, 'error' => 'unknown_type'];
        }
        if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
            return ['ok' => false, 'error' => 'invalid_base_url'];
        }

        $all = self::all();
        if ($id === '') {
            $id = self::newId();
            $all[] = [
                'id' => $id,
                'label' => $label,
                'type' => $type,
                'base_url' => rtrim($baseUrl, '/'),
            ];
        } else {
            $found = false;
            foreach ($all as $i => $row) {
                if ($row['id'] === $id) {
                    $all[$i] = [
                        'id' => $id,
                        'label' => $label,
                        'type' => $type,
                        'base_url' => rtrim($baseUrl, '/'),
                    ];
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return ['ok' => false, 'error' => 'not_found'];
            }
        }

        self::persist($all);
        $config = self::get($id);

        return [
            'ok' => true,
            'config' => $config,
        ];
    }

    /**
     * @param string $id
     * @param callable|null $referenceCounter function(string $id): int
     * @return true|string error code
     */
    public static function delete($id, $referenceCounter = null)
    {
        $id = trim((string) $id);
        if ($id === '' || !self::get($id)) {
            return 'not_found';
        }
        $refs = $referenceCounter
            ? (int) call_user_func($referenceCounter, $id)
            : self::countReferences($id);
        if ($refs > 0) {
            return 'in_use';
        }

        $all = array_values(array_filter(self::all(), function ($row) use ($id) {
            return $row['id'] !== $id;
        }));
        self::persist($all);

        return true;
    }

    /**
     * Count FreeScout teams that reference this config id.
     *
     * @param string $id
     * @return int
     */
    public static function countTeamReferences($id)
    {
        return count(self::teamsForConfig($id));
    }

    /**
     * Count FreeScout mailboxes that reference this config id.
     *
     * @param string $id
     * @param callable|null $mailboxesLoader function(): list of mailboxes
     * @return int
     */
    public static function countMailboxReferences($id, $mailboxesLoader = null)
    {
        return count(self::mailboxesForConfig($id, $mailboxesLoader));
    }

    /**
     * Teams + mailboxes that reference this config id.
     *
     * @param string $id
     * @return int
     */
    public static function countReferences($id)
    {
        return self::countTeamReferences($id) + self::countMailboxReferences($id);
    }

    /**
     * Teams bound to a named provider config (no API keys).
     *
     * @param string $id
     * @return array<int, array{id:int,name:string,has_key:bool,draft_mode:string,draft_place_type:string,draft_place_id:string}>
     */
    public static function teamsForConfig($id)
    {
        $id = trim((string) $id);
        if ($id === '' || !class_exists('\Team') || !method_exists('\Team', 'getTeams')) {
            return [];
        }
        $out = [];
        foreach (\Team::getTeams() as $team) {
            $meta = method_exists($team, 'getMeta') ? $team->getMeta(TeamConnection::META_KEY) : null;
            if (!is_array($meta)) {
                continue;
            }
            $cid = isset($meta['provider_config_id']) ? (string) $meta['provider_config_id'] : '';
            if ($cid !== $id) {
                continue;
            }
            $connection = TeamConnection::get($team);
            $public = TeamConnection::publicView($connection);
            $out[] = [
                'id' => (int) $team->id,
                'name' => (string) $team->first_name,
                'has_key' => $public ? !empty($public['has_key']) : false,
                'draft_mode' => $public ? (string) $public['draft_mode'] : '',
                'draft_place_type' => $public ? (string) $public['draft_place_type'] : '',
                'draft_place_id' => $public ? (string) $public['draft_place_id'] : '',
                'draft_publish_policy' => $public ? (string) $public['draft_publish_policy'] : '',
            ];
        }

        return $out;
    }

    /**
     * FreeScout teams available to attach (not already on this config).
     *
     * @param string $configId
     * @return array<int, array{id:int,name:string,bound_config_id:string}>
     */
    public static function attachableTeams($configId = '')
    {
        $configId = trim((string) $configId);
        if (!class_exists('\Team') || !method_exists('\Team', 'getTeams')) {
            return [];
        }
        $out = [];
        foreach (\Team::getTeams() as $team) {
            $meta = method_exists($team, 'getMeta') ? $team->getMeta(TeamConnection::META_KEY) : null;
            $bound = '';
            if (is_array($meta) && !empty($meta['provider_config_id'])) {
                $bound = (string) $meta['provider_config_id'];
            }
            if ($configId !== '' && $bound === $configId) {
                continue;
            }
            $out[] = [
                'id' => (int) $team->id,
                'name' => (string) $team->first_name,
                'bound_config_id' => $bound,
            ];
        }

        return $out;
    }

    /**
     * Mailboxes bound to a named provider config (no API keys).
     *
     * @param string $id
     * @param callable|null $mailboxesLoader function(): list of mailboxes with getMeta
     * @return array<int, array{id:int,name:string,has_key:bool,draft_mode:string,draft_place_type:string,draft_place_id:string,draft_publish_policy:string}>
     */
    public static function mailboxesForConfig($id, $mailboxesLoader = null)
    {
        $id = trim((string) $id);
        if ($id === '') {
            return [];
        }
        $mailboxes = $mailboxesLoader
            ? call_user_func($mailboxesLoader)
            : self::defaultMailboxes();
        if (!is_array($mailboxes) && !($mailboxes instanceof \Traversable)) {
            return [];
        }
        $out = [];
        foreach ($mailboxes as $mailbox) {
            $meta = method_exists($mailbox, 'getMeta') ? $mailbox->getMeta(TeamConnection::META_KEY) : null;
            if (!is_array($meta)) {
                continue;
            }
            $cid = isset($meta['provider_config_id']) ? (string) $meta['provider_config_id'] : '';
            if ($cid !== $id) {
                continue;
            }
            $connection = MailboxConnection::get($mailbox);
            $public = MailboxConnection::publicView($connection);
            $out[] = [
                'id' => (int) (isset($mailbox->id) ? $mailbox->id : 0),
                'name' => isset($mailbox->name) ? (string) $mailbox->name : (string) (isset($mailbox->id) ? $mailbox->id : ''),
                'has_key' => $public ? !empty($public['has_key']) : false,
                'draft_mode' => $public ? (string) $public['draft_mode'] : '',
                'draft_place_type' => $public ? (string) $public['draft_place_type'] : '',
                'draft_place_id' => $public ? (string) $public['draft_place_id'] : '',
                'draft_publish_policy' => $public ? (string) $public['draft_publish_policy'] : '',
            ];
        }

        return $out;
    }

    /**
     * Mailboxes available to attach (not already on this config).
     *
     * @param string $configId
     * @param callable|null $mailboxesLoader
     * @return array<int, array{id:int,name:string,bound_config_id:string}>
     */
    public static function attachableMailboxes($configId = '', $mailboxesLoader = null)
    {
        $configId = trim((string) $configId);
        $mailboxes = $mailboxesLoader
            ? call_user_func($mailboxesLoader)
            : self::defaultMailboxes();
        if (!is_array($mailboxes) && !($mailboxes instanceof \Traversable)) {
            return [];
        }
        $out = [];
        foreach ($mailboxes as $mailbox) {
            $meta = method_exists($mailbox, 'getMeta') ? $mailbox->getMeta(TeamConnection::META_KEY) : null;
            $bound = '';
            if (is_array($meta) && !empty($meta['provider_config_id'])) {
                $bound = (string) $meta['provider_config_id'];
            }
            if ($configId !== '' && $bound === $configId) {
                continue;
            }
            $out[] = [
                'id' => (int) (isset($mailbox->id) ? $mailbox->id : 0),
                'name' => isset($mailbox->name) ? (string) $mailbox->name : (string) (isset($mailbox->id) ? $mailbox->id : ''),
                'bound_config_id' => $bound,
            ];
        }

        return $out;
    }

    /**
     * @return array
     */
    protected static function defaultMailboxes()
    {
        if (!class_exists('\App\Mailbox')) {
            return [];
        }
        try {
            return \App\Mailbox::all()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Create configs from legacy wiki.base_url + team provider types; rewrite team meta.
     *
     * @param ProviderRegistry|null $registry
     * @param callable|null $teamsLoader function(): list of teams
     * @param callable|null $baseUrlLoader function(): string
     * @return array{created:int,updated_teams:int}
     */
    public static function migrateFromLegacy(?ProviderRegistry $registry = null, $teamsLoader = null, $baseUrlLoader = null)
    {
        $baseUrl = $baseUrlLoader
            ? trim((string) call_user_func($baseUrlLoader))
            : InstanceSettings::baseUrl();
        if ($baseUrl !== '' && !InstanceSettings::isValidBaseUrl($baseUrl)) {
            $baseUrl = '';
        }
        $baseUrl = $baseUrl !== '' ? rtrim($baseUrl, '/') : '';

        $teams = $teamsLoader
            ? call_user_func($teamsLoader)
            : (class_exists('\Team') && method_exists('\Team', 'getTeams') ? \Team::getTeams() : []);

        /** @var array<string, string> type => config id */
        $byType = [];
        $knownIds = [];
        foreach (self::all() as $row) {
            $knownIds[$row['id']] = true;
            if (!isset($byType[$row['type']])) {
                $byType[$row['type']] = $row['id'];
            }
        }

        $created = 0;
        $updated = 0;

        // Only create missing configs when none exist yet for a used type.
        if ($baseUrl !== '') {
            $typesUsed = [];
            foreach ($teams as $team) {
                $meta = method_exists($team, 'getMeta') ? $team->getMeta(TeamConnection::META_KEY) : null;
                if (!is_array($meta)) {
                    continue;
                }
                if (!empty($meta['provider_config_id'])) {
                    continue;
                }
                $type = isset($meta['provider']) ? strtolower(trim((string) $meta['provider'])) : '';
                if ($type !== '') {
                    $typesUsed[$type] = true;
                }
            }
            if (!$typesUsed && !$byType) {
                $typesUsed['outline'] = true;
            }
            foreach (array_keys($typesUsed) as $type) {
                if (!empty($byType[$type])) {
                    continue;
                }
                if ($registry && !$registry->get($type)) {
                    continue;
                }
                $label = $type;
                if ($registry) {
                    $p = $registry->get($type);
                    if ($p) {
                        $label = $p->label();
                    }
                }
                $res = self::upsert([
                    'label' => $label,
                    'type' => $type,
                    'base_url' => $baseUrl,
                ], $registry);
                if (!empty($res['ok']) && !empty($res['config']['id'])) {
                    $byType[$type] = $res['config']['id'];
                    $created++;
                }
            }
        }

        foreach ($teams as $team) {
            $meta = method_exists($team, 'getMeta') ? $team->getMeta(TeamConnection::META_KEY) : null;
            if (!is_array($meta)) {
                continue;
            }
            $existingId = isset($meta['provider_config_id']) ? trim((string) $meta['provider_config_id']) : '';
            if ($existingId !== '' && isset($knownIds[$existingId])) {
                continue;
            }
            $type = isset($meta['provider']) ? strtolower(trim((string) $meta['provider'])) : '';
            if ($type === '' || empty($byType[$type])) {
                continue;
            }
            $meta['provider_config_id'] = $byType[$type];
            // Keep legacy provider for one release as fallback; runtime prefers config.
            if (method_exists($team, 'setMeta')) {
                $team->setMeta(TeamConnection::META_KEY, $meta);
                if (method_exists($team, 'save')) {
                    $team->save();
                }
                $updated++;
            }
        }

        return [
            'created' => $created,
            'updated_teams' => $updated,
        ];
    }

    /**
     * @param array $row
     * @return array{id:string,label:string,type:string,base_url:string}|null
     */
    protected static function normalizeRow(array $row)
    {
        $id = isset($row['id']) ? trim((string) $row['id']) : '';
        $label = isset($row['label']) ? trim((string) $row['label']) : '';
        $type = isset($row['type']) ? strtolower(trim((string) $row['type'])) : '';
        $baseUrl = isset($row['base_url']) ? trim((string) $row['base_url']) : '';
        if ($id === '' || $label === '' || $type === '') {
            return null;
        }
        if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
            return null;
        }

        return [
            'id' => $id,
            'label' => $label,
            'type' => $type,
            'base_url' => rtrim($baseUrl, '/'),
        ];
    }

    /**
     * @param array $all
     * @return void
     */
    protected static function persist(array $all)
    {
        $all = array_values($all);
        if (self::$memory !== null) {
            self::$memory = $all;

            return;
        }
        if (class_exists('\Option')) {
            \Option::set(self::OPTION_KEY, json_encode($all));
        }
    }

    /**
     * @return string
     */
    protected static function newId()
    {
        try {
            return bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            return uniqid('pc_', true);
        }
    }
}
