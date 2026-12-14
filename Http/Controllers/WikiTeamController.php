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
     * Edit provider, group and key for one team.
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
            'hasAdminKey' => InstanceSettings::hasAdminKey(),
        ]);
    }

    /**
     * Persist a complete team connection. Incomplete saves are rejected.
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
            'group_id' => (string) $request->input('group_id', ''),
            'group_name' => (string) $request->input('group_name', ''),
            'api_key' => (string) $request->input('api_key', ''),
        ]);

        if ($result !== true) {
            return redirect()
                ->route('wiki.teams.edit', ['id' => $id])
                ->with('flash_error', __('Provider, group and API key are required.'));
        }

        return redirect()
            ->route('wiki.teams.edit', ['id' => $id])
            ->with('flash_success_floating', __('Saved'));
    }

    /**
     * Groups list via admin key only. Never returns the admin key.
     */
    public function groups(Request $request)
    {
        $this->authorizeAdmin();

        $baseUrl = InstanceSettings::baseUrl();
        $adminKey = InstanceSettings::adminApiKey();
        if ($baseUrl === '' || $adminKey === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Set the wiki base URL and admin key first.'),
                'groups' => [],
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
                'groups' => [],
            ]));
        }

        $groups = $provider->listGroups($baseUrl, $adminKey);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'groups' => $groups,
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
