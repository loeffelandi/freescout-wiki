<?php

namespace Modules\Wiki\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;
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
                $teams[] = [
                    'id' => (int) $team->id,
                    'name' => (string) $team->first_name,
                    'connection' => TeamConnection::publicView($connection),
                ];
            }
        }

        return view('wiki::teams.index', [
            'teams' => $teams,
            'baseUrl' => InstanceSettings::baseUrl(),
        ]);
    }

    /**
     * Edit provider and service-account key for one team.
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

        return view('wiki::teams.edit', [
            'team' => $team,
            'connection' => TeamConnection::publicView($connection),
            'providers' => $registry->choices(),
            'baseUrl' => InstanceSettings::baseUrl(),
            'testUrl' => route('wiki.test'),
        ]);
    }

    /**
     * Persist provider + API key. Incomplete saves are rejected.
     */
    public function save(Request $request, $id)
    {
        $this->authorizeAdmin();
        $team = $this->findTeam($id);
        if (!$team) {
            abort(404);
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $provider = (string) $request->input('provider', '');
        if (!$registry->get($provider)) {
            return redirect()
                ->route('wiki.teams.edit', ['id' => $id])
                ->with('flash_error', __('Unknown provider.'));
        }

        $result = TeamConnection::save($team, [
            'provider' => $provider,
            'api_key' => (string) $request->input('api_key', ''),
        ]);

        if ($result !== true) {
            return redirect()
                ->route('wiki.teams.edit', ['id' => $id])
                ->with('flash_error', __('Provider and API key are required.'));
        }

        return redirect()
            ->route('wiki.teams.edit', ['id' => $id])
            ->with('flash_success_floating', __('Saved'));
    }

    /**
     * Probe base URL + team service-account key. Never echoes the key.
     */
    public function test(Request $request)
    {
        $this->authorizeAdmin();

        $baseUrl = InstanceSettings::baseUrl();
        if ($baseUrl === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Set the wiki base URL under Manage → Settings → Wiki first.'),
            ]));
        }

        if (!preg_match('#^https://#i', $baseUrl)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Base URL must start with https://'),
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

        $providerId = (string) $request->input('provider', 'outline');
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
