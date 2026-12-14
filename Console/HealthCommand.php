<?php

namespace Modules\Wiki\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only health check for UpdateGuard.
 *
 *   php artisan wiki:health
 *   php artisan wiki:health --json
 *
 * Exit 0 means healthy. Exit 1 means unhealthy.
 * The command does not write, migrate, or use the network.
 */
class HealthCommand extends Command
{
    protected $signature = 'wiki:health {--json : Print a JSON object}';

    protected $description = 'Read-only Wiki Connector health check (UpdateGuard)';

    public function handle()
    {
        $root = dirname(__DIR__);
        $checks = [
            'files' => $this->files($root),
            'classes' => $this->classes(),
            'views' => $this->views($root),
            'routes' => $this->routes(),
            'assets' => $this->assets(),
            'database' => $this->database(),
            'version' => $this->versionsMatch($root),
            'interop' => $this->interop($root),
        ];

        $failed = 0;
        foreach ($checks as $result) {
            if ($result !== 'ok') {
                $failed++;
            }
        }

        $status = $failed === 0 ? 'ok' : 'fail';
        $payload = [
            'status' => $status,
            'module' => 'Wiki Connector',
            'version' => $this->manifestVersion($root),
            'checks' => $checks,
        ];

        if ($this->option('json')) {
            $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                $this->line('{"status":"fail","module":"Wiki Connector","version":"","checks":{"json":"encode failed"}}');

                return 1;
            }
            $this->line($encoded);

            return $failed === 0 ? 0 : 1;
        }

        foreach ($checks as $name => $result) {
            $this->line(str_pad($name, 12).$result);
        }
        $this->line('Wiki Connector '.$payload['version'].': '.$status);

        return $failed === 0 ? 0 : 1;
    }

    /**
     * @param string $root
     * @return string
     */
    protected function files($root)
    {
        $relative = [
            'module.json',
            'version.txt',
            'interop.json',
            'start.php',
            'Config/config.php',
            'Providers/WikiServiceProvider.php',
            'Console/HealthCommand.php',
            'Http/routes.php',
            'Public/css/module.css',
            'Public/js/module.js',
            'Public/img/module.png',
            'Public/img/logo.svg',
            'Resources/views/settings.blade.php',
            'Resources/views/partials/sidebar.blade.php',
            'Database/Migrations/2026_12_14_130000_create_wiki_tables.php',
            'Database/Migrations/2026_12_14_161500_create_wiki_share_sends.php',
            'Database/Migrations/2026_12_14_180000_remove_legacy_wiki_admin_api_key.php',
            'Database/Migrations/2026_12_14_190000_create_wiki_ask_cache.php',
            'Database/Migrations/2026_12_14_200000_add_mailbox_id_to_wiki_search_cache.php',
        ];
        $missing = [];
        foreach ($relative as $path) {
            $full = $root.'/'.$path;
            if (!is_file($full) || !is_readable($full)) {
                $missing[] = $path;
            }
        }

        return $missing ? 'missing '.implode(', ', $missing) : 'ok';
    }

    /**
     * @return string
     */
    protected function classes()
    {
        $classes = [
            'Modules\\Wiki\\Providers\\WikiServiceProvider',
            'Modules\\Wiki\\Console\\HealthCommand',
            'Modules\\Wiki\\Knowledge\\ProviderRegistry',
            'Modules\\Wiki\\Knowledge\\Outline\\OutlineProvider',
            'Modules\\Wiki\\Http\\Controllers\\WikiTicketController',
        ];
        $missing = [];
        foreach ($classes as $class) {
            if (!class_exists($class)) {
                $missing[] = $class;
            }
        }

        return $missing ? 'missing '.implode(', ', $missing) : 'ok';
    }

    /**
     * @param string $root
     * @return string
     */
    protected function views($root)
    {
        $relative = [
            'Resources/views/settings.blade.php',
            'Resources/views/partials/sidebar.blade.php',
        ];
        $missing = [];
        foreach ($relative as $path) {
            if (!is_file($root.'/'.$path)) {
                $missing[] = $path;
            }
        }

        return $missing ? 'missing '.implode(', ', $missing) : 'ok';
    }

    /**
     * @return string
     */
    protected function routes()
    {
        $names = [
            'wiki.ticket.panel',
            'wiki.ticket.search',
            'wiki.ticket.ask',
            'wiki.test',
        ];
        $missing = [];
        foreach ($names as $name) {
            try {
                $exists = Route::has($name);
            } catch (\Throwable $e) {
                $exists = false;
            }
            if (!$exists) {
                $missing[] = $name;
            }
        }

        return $missing ? 'missing '.implode(', ', $missing) : 'ok';
    }

    /**
     * @return string
     */
    protected function assets()
    {
        $relative = ['css/module.css', 'js/module.js', 'img/module.png'];
        $missing = [];
        foreach ($relative as $path) {
            try {
                $full = public_path('modules/wiki/'.$path);
                $readable = is_file($full) && is_readable($full);
            } catch (\Throwable $e) {
                $readable = false;
            }
            if (!$readable) {
                $missing[] = 'modules/wiki/'.$path;
            }
        }

        return $missing ? 'missing '.implode(', ', $missing) : 'ok';
    }

    /**
     * @return string
     */
    protected function database()
    {
        $tables = [
            'wiki_links' => ['conversation_id', 'provider', 'document_id'],
            'wiki_search_cache' => ['conversation_id', 'team_id', 'mailbox_id', 'thread_id'],
            'wiki_share_sends' => ['conversation_id', 'provider', 'document_id', 'url'],
            'wiki_ask_cache' => ['conversation_id', 'scope_hash', 'request_hash'],
        ];
        try {
            foreach ($tables as $table => $columns) {
                if (!Schema::hasTable($table)) {
                    return $table.' missing';
                }
                foreach ($columns as $column) {
                    if (!Schema::hasColumn($table, $column)) {
                        return $table.' '.$column.' missing';
                    }
                }
                \DB::table($table)->select($columns)->limit(1)->get();
            }
        } catch (\Throwable $e) {
            return 'wiki tables query failed';
        }

        return 'ok';
    }

    /**
     * @param string $root
     * @return string
     */
    protected function versionsMatch($root)
    {
        $version = $this->manifestVersion($root);
        $file = trim((string) @file_get_contents($root.'/version.txt'));
        if ($version === '' || $file === '' || $version !== $file) {
            return 'version.txt does not match module.json';
        }

        return 'ok';
    }

    /**
     * @param string $root
     * @return string
     */
    protected function interop($root)
    {
        $doc = json_decode((string) @file_get_contents($root.'/interop.json'), true);
        if (!is_array($doc) || !isset($doc['project']['id']) || $doc['project']['id'] !== 'wiki-connector') {
            return 'interop.json missing project id wiki-connector';
        }
        if (empty($doc['compatibility']['freescout']) || empty($doc['compatibility']['php'])) {
            return 'interop.json missing compatibility';
        }
        $teams = $doc['compatibility']['projects']['teams'] ?? null;
        if (!is_array($teams) || ($teams['relationship'] ?? '') !== 'optional_integration' || !empty($teams['required'])) {
            return 'interop.json teams must be an optional integration';
        }

        return 'ok';
    }

    /**
     * @param string $root
     * @return string
     */
    protected function manifestVersion($root)
    {
        $manifest = json_decode((string) @file_get_contents($root.'/module.json'), true);
        if (!is_array($manifest) || !isset($manifest['version'])) {
            return '';
        }

        return (string) $manifest['version'];
    }
}
