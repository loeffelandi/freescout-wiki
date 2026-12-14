<?php

namespace Modules\Wiki\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Wiki\Support\MailboxConnection;
use Modules\Wiki\Support\ProviderConfigs;
use Modules\Wiki\Support\TeamAccess;
use Modules\Wiki\Support\TeamConnection;

/**
 * AJAX helpers for Wiki settings: delete provider, attach/detach teams.
 */
class WikiSettingsAjaxController extends Controller
{
    /**
     * Delete a named provider config (blocked when teams still reference it).
     */
    public function deleteProvider(Request $request)
    {
        $this->authorizeAdmin();
        $id = trim((string) $request->input('id', ''));
        $result = ProviderConfigs::delete($id);
        if ($result === true) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'success',
                'msg' => __('Deleted'),
            ]));
        }
        $messages = [
            'not_found' => __('Unknown provider.'),
            'in_use' => __('Cannot delete a provider that is still used by a team or mailbox.'),
        ];

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'error',
            'msg' => isset($messages[$result]) ? $messages[$result] : __('Could not save provider.'),
            'error' => $result,
        ]), $result === 'in_use' ? 409 : 400);
    }

    /**
     * Attach or update a FreeScout team on a named provider config.
     */
    public function saveTeam(Request $request)
    {
        $this->authorizeAdmin();
        if (!TeamAccess::teamsAvailable()) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Teams module is not active.'),
            ]), 400);
        }
        $teamId = (int) $request->input('team_id', 0);
        $team = $this->findTeam($teamId);
        if (!$team) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No teams found. Create a team in the Teams module first.'),
            ]), 404);
        }

        $configId = trim((string) $request->input('provider_config_id', ''));
        if ($configId === '' || !ProviderConfigs::get($configId)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Unknown provider.'),
            ]), 400);
        }

        $result = TeamConnection::save($team, [
            'provider_config_id' => $configId,
            'api_key' => (string) $request->input('api_key', ''),
            'draft_mode' => (string) $request->input('draft_mode', ''),
            'draft_place_type' => (string) $request->input('draft_place_type', ''),
            'draft_place_id' => (string) $request->input('draft_place_id', ''),
            'draft_publish_policy' => (string) $request->input('draft_publish_policy', ''),
        ]);

        if ($result !== true) {
            $messages = [
                'incomplete' => __('Provider and API key are required.'),
                'unknown_provider_config' => __('Unknown provider.'),
                'fixed_requires_place' => __('Fixed draft mode needs a place id.'),
                'invalid_mode' => __('Draft mode must be fixed or free.'),
                'invalid_place' => __('Place type must be collection or document.'),
                'key_looks_like_url' => __('The API key looks like a URL. Paste the service account API key, not the base URL.'),
            ];

            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => isset($messages[$result]) ? $messages[$result] : __('Could not save.'),
                'error' => $result,
            ]), 400);
        }

        $connection = TeamConnection::publicView(TeamConnection::get($team));

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'msg' => __('Saved'),
            'team' => [
                'id' => (int) $team->id,
                'name' => (string) $team->first_name,
                'has_key' => $connection ? !empty($connection['has_key']) : false,
                'draft_mode' => $connection ? (string) $connection['draft_mode'] : '',
                'draft_place_type' => $connection ? (string) $connection['draft_place_type'] : '',
                'draft_place_id' => $connection ? (string) $connection['draft_place_id'] : '',
                'draft_publish_policy' => $connection ? (string) $connection['draft_publish_policy'] : '',
            ],
        ]));
    }

    /**
     * Detach a team from its wiki provider config.
     */
    public function detachTeam(Request $request)
    {
        $this->authorizeAdmin();
        if (!TeamAccess::teamsAvailable()) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Teams module is not active.'),
            ]), 400);
        }
        $teamId = (int) $request->input('team_id', 0);
        $team = $this->findTeam($teamId);
        if (!$team) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No teams found. Create a team in the Teams module first.'),
            ]), 404);
        }
        TeamConnection::clear($team);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'msg' => __('Removed'),
            'team_id' => $teamId,
        ]));
    }

    /**
     * Teams that can be attached to a provider (JSON for the modal).
     */
    public function attachableTeams(Request $request)
    {
        $this->authorizeAdmin();
        if (!TeamAccess::teamsAvailable()) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'success',
                'teams' => [],
            ]));
        }
        $configId = trim((string) $request->input('provider_config_id', ''));

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'teams' => ProviderConfigs::attachableTeams($configId),
        ]));
    }

    /**
     * Attach or update a FreeScout mailbox on a named provider config.
     */
    public function saveMailbox(Request $request)
    {
        $this->authorizeAdmin();
        $mailboxId = (int) $request->input('mailbox_id', 0);
        $mailbox = MailboxConnection::find($mailboxId);
        if (!$mailbox) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Mailbox not found.'),
            ]), 404);
        }

        $configId = trim((string) $request->input('provider_config_id', ''));
        if ($configId === '' || !ProviderConfigs::get($configId)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Unknown provider.'),
            ]), 400);
        }

        $result = MailboxConnection::save($mailbox, [
            'provider_config_id' => $configId,
            'api_key' => (string) $request->input('api_key', ''),
            'draft_mode' => (string) $request->input('draft_mode', ''),
            'draft_place_type' => (string) $request->input('draft_place_type', ''),
            'draft_place_id' => (string) $request->input('draft_place_id', ''),
            'draft_publish_policy' => (string) $request->input('draft_publish_policy', ''),
        ]);

        if ($result !== true) {
            $messages = [
                'incomplete' => __('Provider and API key are required.'),
                'unknown_provider_config' => __('Unknown provider.'),
                'fixed_requires_place' => __('Fixed draft mode needs a place id.'),
                'invalid_mode' => __('Draft mode must be fixed or free.'),
                'invalid_place' => __('Place type must be collection or document.'),
                'key_looks_like_url' => __('The API key looks like a URL. Paste the service account API key, not the base URL.'),
            ];

            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => isset($messages[$result]) ? $messages[$result] : __('Could not save.'),
                'error' => $result,
            ]), 400);
        }

        $connection = MailboxConnection::publicView(MailboxConnection::get($mailbox));

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'msg' => __('Saved'),
            'mailbox' => [
                'id' => (int) $mailbox->id,
                'name' => (string) $mailbox->name,
                'has_key' => $connection ? !empty($connection['has_key']) : false,
                'draft_mode' => $connection ? (string) $connection['draft_mode'] : '',
                'draft_place_type' => $connection ? (string) $connection['draft_place_type'] : '',
                'draft_place_id' => $connection ? (string) $connection['draft_place_id'] : '',
                'draft_publish_policy' => $connection ? (string) $connection['draft_publish_policy'] : '',
            ],
        ]));
    }

    /**
     * Detach a mailbox from its wiki provider config.
     */
    public function detachMailbox(Request $request)
    {
        $this->authorizeAdmin();
        $mailboxId = (int) $request->input('mailbox_id', 0);
        $mailbox = MailboxConnection::find($mailboxId);
        if (!$mailbox) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Mailbox not found.'),
            ]), 404);
        }
        MailboxConnection::clear($mailbox);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'msg' => __('Removed'),
            'mailbox_id' => $mailboxId,
        ]));
    }

    /**
     * Mailboxes that can be attached to a provider (JSON for the modal).
     */
    public function attachableMailboxes(Request $request)
    {
        $this->authorizeAdmin();
        $configId = trim((string) $request->input('provider_config_id', ''));

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'mailboxes' => ProviderConfigs::attachableMailboxes($configId),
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
