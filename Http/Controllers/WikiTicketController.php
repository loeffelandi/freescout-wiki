<?php

namespace Modules\Wiki\Http\Controllers;

use App\Conversation;
use App\Thread;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\TeamAccess;
use Modules\Wiki\Support\TicketPanel;

class WikiTicketController extends Controller
{
    /**
     * Background refresh or manual search.
     */
    public function search(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $q = $request->input('q');
        $persist = (bool) $request->input('persist', false);
        $override = $q === null || $q === '' ? null : (string) $q;
        // Manual query never persists over the inbound cache unless clearing back to stored.
        if ($override !== null) {
            $persist = false;
            $payload = TicketPanel::searchNow($user, $conversation, $override, false);
        } else {
            $payload = TicketPanel::searchNow($user, $conversation, null, $persist);
        }

        return response()->json(TeamAccess::scrubSecrets(array_merge(['status' => 'success'], $payload)));
    }

    /**
     * Stored sidebar payload (links + cached hits).
     */
    public function panel(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $payload = TicketPanel::payload(auth()->user(), $conversation);

        return response()->json(TeamAccess::scrubSecrets(array_merge(['status' => 'success'], $payload)));
    }

    /**
     * Read document text into the sidebar (never redirect to internal URL).
     */
    public function read(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $providerId = (string) $request->input('provider', '');
        $documentId = (string) $request->input('document_id', '');
        $teamId = (int) $request->input('team_id', 0);

        $connection = $this->connectionForUserTeam($user, $teamId, $providerId);
        if (!$connection) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No access'),
            ]), 403);
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $provider = $registry->get($providerId);
        if (!$provider) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Unknown provider.'),
            ]));
        }

        $result = $provider->read(InstanceSettings::baseUrl(), $connection['api_key'], $documentId);
        if (isset($result['error'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => (string) $result['error'],
            ]));
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'id' => $result['id'],
            'title' => $result['title'],
            'text' => $result['text'],
            // Deliberately omit internal URL as a reading target.
        ]));
    }

    /**
     * Persist a wiki_links row.
     */
    public function link(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $link = WikiLink::linkOnce((int) $conversation->id, [
            'provider' => (string) $request->input('provider', ''),
            'document_id' => (string) $request->input('document_id', ''),
            'url' => (string) $request->input('url', ''),
            'title' => (string) $request->input('title', ''),
            'collection' => $request->input('collection'),
        ]);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'link' => [
                'id' => (int) $link->id,
                'provider' => (string) $link->provider,
                'document_id' => (string) $link->document_id,
                'title' => (string) $link->title,
                'collection' => $link->collection,
                'url' => (string) $link->url,
            ],
        ]));
    }

    /**
     * Remove a wiki_links row only in FreeScout.
     */
    public function unlink(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        WikiLink::unlink((int) $conversation->id, (int) $request->input('link_id', 0));

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
        ]));
    }

    /**
     * Internal note with title only — never a customer reply, never an internal URL.
     */
    public function note(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $title = trim((string) $request->input('title', ''));
        if ($title === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Title required'),
            ]));
        }
        // Title only — strip anything that looks like a URL just in case.
        $title = preg_replace('#https?://\S+#i', '', $title);
        $title = trim(preg_replace('/\s+/u', ' ', (string) $title));
        $body = e($title);

        $conversation->createUserThread($user, $body, [
            'type' => Thread::TYPE_NOTE,
        ]);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
        ]));
    }

    /**
     * @param Request $request
     * @return Conversation
     */
    protected function conversationOrFail(Request $request)
    {
        $id = (int) $request->input('conversation_id', 0);
        $conversation = Conversation::find($id);
        $user = auth()->user();
        if (!$conversation || !$user || !$conversation->userHasAccessToMailbox((int) $user->id)) {
            abort(403);
        }

        return $conversation;
    }

    /**
     * @param \App\User $user
     * @param int $teamId
     * @param string $providerId
     * @return array|null
     */
    protected function connectionForUserTeam($user, $teamId, $providerId)
    {
        $access = new TeamAccess(app(ProviderRegistry::class));
        foreach ($access->connectionsForUser($user) as $connection) {
            if ((int) $connection['team_id'] === (int) $teamId && $connection['provider'] === $providerId) {
                return $connection;
            }
        }
        // Fallback: any of the user's connections for this provider.
        foreach ($access->connectionsForUser($user) as $connection) {
            if ($connection['provider'] === $providerId) {
                return $connection;
            }
        }

        return null;
    }
}
