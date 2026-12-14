<?php

namespace Modules\Wiki\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\ProviderConfigs;
use Modules\Wiki\Support\TeamAccess;
use Modules\Wiki\Support\TeamConnection;

class WikiTeamController extends Controller
{
    /**
     * Fallback team picker when Teams has no edit hook.
     */
    public function index()
    {
        $this->authorizeAdmin();

        $teams = [];
        if (class_exists('\Team') && method_exists('\Team', 'getTeams')) {
            foreach (\Team::getTeams() as $team) {
                $connection = TeamConnection::get($team);
                $public = TeamConnection::publicView($connection);
                if ($public && !empty($public['provider_config_id'])) {
                    $cfg = ProviderConfigs::get($public['provider_config_id']);
                    if ($cfg) {
                        $public['provider_label'] = $cfg['label'];
                    }
                }
                $teams[] = [
                    'id' => (int) $team->id,
                    'name' => (string) $team->first_name,
                    'connection' => $public,
                ];
            }
        }

        return view('wiki::teams.index', [
            'teams' => $teams,
            'hasProviders' => count(ProviderConfigs::all()) > 0,
        ]);
    }

    /**
     * Edit provider config and service-account key for one team.
     */
    public function edit($id)
    {
        $this->authorizeAdmin();
        $team = $this->findTeam($id);
        if (!$team) {
            abort(404);
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $connection = TeamConnection::get($team);
        $providerNotes = [];
        foreach ($registry->all() as $provider) {
            $providerNotes[$provider->id()] = [
                'beta' => method_exists($provider, 'isBeta') && $provider->isBeta(),
                'note' => method_exists($provider, 'maturityNote') ? (string) $provider->maturityNote() : '',
            ];
        }

        $configMeta = [];
        foreach (ProviderConfigs::all() as $row) {
            $configMeta[$row['id']] = [
                'type' => $row['type'],
                'base_url' => $row['base_url'],
                'label' => $row['label'],
            ];
        }

        return view('wiki::teams.edit', [
            'team' => $team,
            'connection' => TeamConnection::publicView($connection),
            'providers' => ProviderConfigs::choices($registry),
            'configMeta' => $configMeta,
            'providerNotes' => $providerNotes,
            'testUrl' => route('wiki.test'),
        ]);
    }

    /**
     * Persist provider config + API key. Incomplete saves are rejected.
     */
    public function save(Request $request, $id)
    {
        $this->authorizeAdmin();
        $team = $this->findTeam($id);
        if (!$team) {
            abort(404);
        }

        $configId = (string) $request->input('provider_config_id', '');
        if ($configId === '' || !ProviderConfigs::get($configId)) {
            return redirect()
                ->route('wiki.teams.edit', ['id' => $id])
                ->with('flash_error', __('Unknown provider.'));
        }

        $result = TeamConnection::save($team, [
            'provider_config_id' => $configId,
            'api_key' => (string) $request->input('api_key', ''),
            'draft_mode' => (string) $request->input('draft_mode', ''),
            'draft_place_type' => (string) $request->input('draft_place_type', ''),
            'draft_place_id' => (string) $request->input('draft_place_id', ''),
        ]);

        if ($result !== true) {
            $messages = [
                'incomplete' => __('Provider and API key are required.'),
                'unknown_provider_config' => __('Unknown provider.'),
                'fixed_requires_place' => __('Fixed draft mode needs a place id.'),
                'invalid_mode' => __('Draft mode must be fixed or free.'),
                'invalid_place' => __('Place type must be collection or document.'),
                'key_looks_like_url' => __('The API key looks like a URL. Paste the Outline key, not the base URL.'),
                'invalid_base_url' => __('Base URL must be an https URL with a host.'),
            ];
            $msg = isset($messages[$result]) ? $messages[$result] : __('Could not save.');

            return redirect()
                ->route('wiki.teams.edit', ['id' => $id])
                ->with('flash_error', $msg);
        }

        return redirect()
            ->route('wiki.teams.edit', ['id' => $id])
            ->with('flash_success_floating', __('Saved'));
    }

    /**
     * Probe named provider config + team service-account key. Never echoes the key.
     */
    public function test(Request $request)
    {
        $this->authorizeAdmin();

        $configId = trim((string) $request->input('provider_config_id', ''));
        $config = $configId !== '' ? ProviderConfigs::get($configId) : null;
        if (!$config) {
            $teamId = (int) $request->input('team_id', 0);
            $team = $teamId ? $this->findTeam($teamId) : null;
            $connection = $team ? TeamConnection::get($team) : null;
            if ($connection && !empty($connection['provider_config_id'])) {
                $config = ProviderConfigs::get($connection['provider_config_id']);
            }
        }

        if (!$config) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Create a knowledge provider under Manage → Settings → Wiki first.'),
            ]));
        }

        $baseUrl = (string) $config['base_url'];
        if ($baseUrl === '' || !InstanceSettings::isValidBaseUrl($baseUrl)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Base URL must be an https URL with a host.'),
            ]));
        }

        $apiKey = trim((string) $request->input('api_key', ''));
        $teamId = (int) $request->input('team_id', 0);
        if ($apiKey === '' || preg_match('#^\*+$#', $apiKey)) {
            $team = $teamId ? $this->findTeam($teamId) : null;
            $connection = $team ? TeamConnection::get($team) : null;
            $apiKey = $connection ? $connection['api_key'] : '';
        }

        if ($apiKey === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Paste a service account API key first.'),
            ]));
        }

        if (InstanceSettings::looksLikeUrl($apiKey)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('The API key looks like a URL. Paste the Outline key (starts with ol_api_), not the base URL.'),
            ]));
        }

        $providerId = (string) $config['type'];
        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $provider = $registry->get($providerId);
        if (!$provider) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Unknown provider.'),
            ]));
        }

        try {
            $result = $provider->testConnection($baseUrl, $apiKey);
        } catch (\Throwable $e) {
            \Helper::logException($e);

            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Connection test failed.'),
            ]));
        }

        if (empty($result['ok'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => isset($result['message']) ? (string) $result['message'] : __('Connection test failed.'),
            ]));
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'msg' => __('Connection OK'),
        ]));
    }

    /**
     * @return void
     */
    protected function authorizeAdmin()
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            \Helper::denyAccess();
        }
    }

    /**
     * @param int $id
     * @return \App\User|null
     */
    protected function findTeam($id)
    {
        if (!class_exists('\Team')) {
            return null;
        }
        $team = \Team::findTeam((int) $id);
        if (!$team || !\Team::isTeam($team) || \Team::isDeleted($team)) {
            return null;
        }

        return $team;
    }
}
