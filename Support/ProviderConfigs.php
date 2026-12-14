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
    const LEGACY_MIGRATED_OPTION = 'wiki.legacy_migrated';

    /** @var array|null in-memory store for unit tests */
    protected static $memory = null;

    /** @var bool|null in-memory legacy migration flag for unit tests */
    protected static $legacyMigratedMemory = null;

    /**
     * @param array|null $rows null clears override
     * @return void
     */
    public static function useMemory($rows = [])
    {
        self::$memory = is_array($rows) ? $rows : [];
        self::$legacyMigratedMemory = false;
    }

    /**
     * @return void
     */
    public static function clearMemory()
    {
        self::$memory = null;
        self::$legacyMigratedMemory = null;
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
     * Teams bound to any named provider config, grouped by provider_config_id (single Team::getTeams() call).
     *
     * @param callable|null $teamsLoader function(): list of teams
     * @return array<string, array<int, array{id:int,name:string,has_key:bool,draft_mode:string,draft_place_type:string,draft_place_id:string,draft_publish_policy:string}>>
     */
    public static function teamsGroupedByConfig($teamsLoader = null)
    {
        if ($teamsLoader !== null) {
            $teams = call_user_func($teamsLoader);
        } elseif (class_exists('\Team') && method_exists('\Team', 'getTeams')) {
            $teams = \Team::getTeams();
        } else {
            return [];
        }
        if (!is_array($teams) && !($teams instanceof \Traversable)) {
            return [];
        }

        $grouped = [];
        foreach ($teams as $team) {
            $meta = method_exists($team, 'getMeta') ? $team->getMeta(TeamConnection::META_KEY) : null;
            if (!is_array($meta)) {
                continue;
            }
            $cid = isset($meta['provider_config_id']) ? trim((string) $meta['provider_config_id']) : '';
            if ($cid === '') {
                continue;
            }
            $connection = TeamConnection::get($team);
            $public = TeamConnection::publicView($connection);
            $grouped[$cid][] = [
                'id' => (int) $team->id,
                'name' => (string) $team->first_name,
                'has_key' => $public ? !empty($public['has_key']) : false,
                'draft_mode' => $public ? (string) $public['draft_mode'] : '',
                'draft_place_type' => $public ? (string) $public['draft_place_type'] : '',
                'draft_place_id' => $public ? (string) $public['draft_place_id'] : '',
                'draft_publish_policy' => $public ? (string) $public['draft_publish_policy'] : '',
            ];
        }

        return $grouped;
    }

    /**
     * Teams bound to a named provider config (no API keys).
     *
     * @param string $id
     * @param callable|null $teamsLoader
     * @return array<int, array{id:int,name:string,has_key:bool,draft_mode:string,draft_place_type:string,draft_place_id:string,draft_publish_policy:string}>
     */
    public static function teamsForConfig($id, $teamsLoader = null)
    {
        $id = trim((string) $id);
        if ($id === '') {
            return [];
        }
        $grouped = self::teamsGroupedByConfig($teamsLoader);

        return isset($grouped[$id]) ? $grouped[$id] : [];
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
     * Mailboxes bound to any named provider config, grouped by provider_config_id (single Mailbox::all() call).
     *
     * @param callable|null $mailboxesLoader function(): list of mailboxes with getMeta
     * @return array<string, array<int, array{id:int,name:string,has_key:bool,draft_mode:string,draft_place_type:string,draft_place_id:string,draft_publish_policy:string}>>
     */
    public static function mailboxesGroupedByConfig($mailboxesLoader = null)
    {
        $mailboxes = $mailboxesLoader
            ? call_user_func($mailboxesLoader)
            : self::defaultMailboxes();
        if (!is_array($mailboxes) && !($mailboxes instanceof \Traversable)) {
            return [];
        }

        $grouped = [];
        foreach ($mailboxes as $mailbox) {
            $meta = method_exists($mailbox, 'getMeta') ? $mailbox->getMeta(TeamConnection::META_KEY) : null;
            if (!is_array($meta)) {
                continue;
            }
            $cid = isset($meta['provider_config_id']) ? trim((string) $meta['provider_config_id']) : '';
            if ($cid === '') {
                continue;
            }
            $connection = MailboxConnection::get($mailbox);
            $public = MailboxConnection::publicView($connection);
            $grouped[$cid][] = [
                'id' => (int) (isset($mailbox->id) ? $mailbox->id : 0),
                'name' => isset($mailbox->name) ? (string) $mailbox->name : (string) (isset($mailbox->id) ? $mailbox->id : ''),
                'has_key' => $public ? !empty($public['has_key']) : false,
                'draft_mode' => $public ? (string) $public['draft_mode'] : '',
                'draft_place_type' => $public ? (string) $public['draft_place_type'] : '',
                'draft_place_id' => $public ? (string) $public['draft_place_id'] : '',
                'draft_publish_policy' => $public ? (string) $public['draft_publish_policy'] : '',
            ];
        }

        return $grouped;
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
        $grouped = self::mailboxesGroupedByConfig($mailboxesLoader);

        return isset($grouped[$id]) ? $grouped[$id] : [];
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
     * Validate all provider delete/update/new changes before mutating storage.
     *
     * @param array $incoming
     * @param ProviderRegistry|null $registry
     * @param callable|null $referenceCounter
     * @return array{ok:true}|array{ok:false,error:string}
     */
    public static function applySettingsChanges(array $incoming, ?ProviderRegistry $registry = null, $referenceCounter = null)
    {
        $all = self::all();
        $byId = [];
        foreach ($all as $row) {
            $byId[$row['id']] = $row;
        }

        $deletes = [];
        if (!empty($incoming['wiki.provider_configs_delete']) && is_array($incoming['wiki.provider_configs_delete'])) {
            foreach ($incoming['wiki.provider_configs_delete'] as $deleteId) {
                $did = trim((string) $deleteId);
                if ($did === '' || !isset($byId[$did])) {
                    continue;
                }
                $refs = $referenceCounter
                    ? (int) call_user_func($referenceCounter, $did)
                    : self::countReferences($did);
                if ($refs > 0) {
                    return ['ok' => false, 'error' => 'in_use'];
                }
                $deletes[$did] = true;
            }
        }

        $updates = [];
        if (isset($incoming['wiki.provider_configs']) && is_array($incoming['wiki.provider_configs'])) {
            foreach ($incoming['wiki.provider_configs'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $id = isset($row['id']) ? trim((string) $row['id']) : '';
                if ($id === '' || isset($deletes[$id])) {
                    continue;
                }
                if (!isset($byId[$id])) {
                    return ['ok' => false, 'error' => 'not_found'];
                }
                $validated = self::validateRowData([
                    'label' => (string) ($row['label'] ?? ''),
                    'type' => (string) ($row['type'] ?? ''),
                    'base_url' => (string) ($row['base_url'] ?? ''),
                ], $registry);
                if (empty($validated['ok'])) {
                    return $validated;
                }
                $updates[$id] = array_merge(['id' => $id], $validated['row']);
            }
        }

        $newRow = null;
        if (isset($incoming['wiki.provider_config_new']) && is_array($incoming['wiki.provider_config_new'])) {
            $new = $incoming['wiki.provider_config_new'];
            $newLabel = trim((string) ($new['label'] ?? ''));
            $newType = trim((string) ($new['type'] ?? ''));
            $newUrl = trim((string) ($new['base_url'] ?? ''));
            if ($newLabel !== '' || $newType !== '' || $newUrl !== '') {
                $validated = self::validateRowData([
                    'label' => $newLabel,
                    'type' => $newType,
                    'base_url' => $newUrl,
                ], $registry);
                if (empty($validated['ok'])) {
                    return $validated;
                }
                $newRow = array_merge(['id' => self::newId()], $validated['row']);
            }
        }

        if (!$deletes && !$updates && $newRow === null) {
            return ['ok' => true];
        }

        $next = [];
        foreach ($all as $row) {
            $id = $row['id'];
            if (isset($deletes[$id])) {
                continue;
            }
            $next[] = isset($updates[$id]) ? $updates[$id] : $row;
        }
        if ($newRow !== null) {
            $next[] = $newRow;
        }

        self::persist($next);

        return ['ok' => true];
    }

    /**
     * @param array{label:string,type:string,base_url:string} $data
     * @param ProviderRegistry|null $registry
     * @return array{ok:true,row:array{label:string,type:string,base_url:string}}|array{ok:false,error:string}
     */
    protected static function validateRowData(array $data, ?ProviderRegistry $registry = null)
    {
        $label = trim((string) ($data['label'] ?? ''));
        $type = strtolower(trim((string) ($data['type'] ?? '')));
        $baseUrl = trim((string) ($data['base_url'] ?? ''));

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

        return [
            'ok' => true,
            'row' => [
                'label' => $label,
                'type' => $type,
                'base_url' => rtrim($baseUrl, '/'),
            ],
        ];
    }

    /**
     * @return bool
     */
    public static function isLegacyMigrated()
    {
        if (self::$memory !== null) {
            return !empty(self::$legacyMigratedMemory);
        }

        return class_exists('\Option') && (string) \Option::get(self::LEGACY_MIGRATED_OPTION, '') === '1';
    }

    /**
     * @return void
     */
    protected static function markLegacyMigrated()
    {
        if (self::$memory !== null) {
            self::$legacyMigratedMemory = true;

            return;
        }
        if (class_exists('\Option')) {
            \Option::set(self::LEGACY_MIGRATED_OPTION, '1');
        }
    }

    /**
     * Create configs from legacy wiki.base_url + team provider types; rewrite team meta.
     * Runs once when the legacy migration guard is enabled (default in boot()).
     *
     * @param ProviderRegistry|null $registry
     * @param callable|null $teamsLoader function(): list of teams
     * @param callable|null $baseUrlLoader function(): string
     * @param bool|null $respectGuard null defaults to true when using production loaders
     * @return array{created:int,updated_teams:int,skipped?:bool}
     */
    public static function migrateFromLegacy(?ProviderRegistry $registry = null, $teamsLoader = null, $baseUrlLoader = null, $respectGuard = null)
    {
        $useGuard = $respectGuard !== null ? (bool) $respectGuard : ($teamsLoader === null && $baseUrlLoader === null);
        if ($useGuard && self::isLegacyMigrated()) {
            return [
                'created' => 0,
                'updated_teams' => 0,
                'skipped' => true,
            ];
        }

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
                    $knownIds[$res['config']['id']] = true;
                    $created++;
                }
            }
        }

        $pendingLegacy = 0;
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
            if ($type === '') {
                continue;
            }
            if (empty($byType[$type])) {
                $pendingLegacy++;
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

        if ($baseUrl === '' || ($pendingLegacy === 0 && !empty($knownIds))) {
            self::markLegacyMigrated();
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
