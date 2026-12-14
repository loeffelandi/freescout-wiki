<?php

namespace Modules\Wiki\Http\Controllers;

use App\Conversation;
use App\Thread;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\CustomerShare;
use Modules\Wiki\Support\CustomerShareAction;
use Modules\Wiki\Support\DraftCreate;
use Modules\Wiki\Support\DraftPlacement;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\LinkInput;
use Modules\Wiki\Support\OutlineUrl;
use Modules\Wiki\Support\TeamAccess;
use Modules\Wiki\Support\TeamConnection;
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

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $provider = $registry->get($providerId);
        if (!$provider) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Unknown provider.'),
            ]));
        }

        $access = new TeamAccess($registry);
        if (!$access->readConnections($user, $teamId, $providerId)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No access'),
            ]), 403);
        }

        $baseUrl = InstanceSettings::baseUrl();
        $result = $access->readFirst($user, $baseUrl, $provider, $teamId, $providerId, $documentId);
        if (isset($result['error'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => (string) $result['error'],
            ]));
        }

        $text = (string) $result['text'];
        $outlineUrl = OutlineUrl::absolute(
            $baseUrl,
            isset($result['url']) ? (string) $result['url'] : '',
            isset($result['id']) ? (string) $result['id'] : $documentId
        );

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'id' => $result['id'],
            'title' => $result['title'],
            'text' => $text,
            'html' => $provider->renderHtml($text),
            'reader_class' => $provider->readerCssClass(),
            'outline_url' => $outlineUrl,
        ]));
    }

    /**
     * Persist a wiki_links row.
     */
    public function link(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $normalized = LinkInput::normalize(
            (string) $request->input('provider', ''),
            (string) $request->input('document_id', ''),
            (string) $request->input('title', ''),
            (string) $request->input('url', ''),
            InstanceSettings::baseUrl(),
            $registry->choices()
        );
        if (!is_array($normalized)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => $normalized === 'unknown_provider' ? __('Unknown provider.') : __('Document required.'),
                'error' => $normalized,
            ]));
        }
        $link = WikiLink::linkOnce((int) $conversation->id, [
            'provider' => $normalized['provider'],
            'document_id' => $normalized['document_id'],
            'url' => $normalized['url'],
            'title' => $normalized['title'],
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
     * Lookup or create a customer share URL for a document (never returns internal URL).
     */
    public function share(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $create = (bool) $request->input('create', false);
        $result = CustomerShareAction::run(
            $user,
            (int) $request->input('team_id', 0),
            (string) $request->input('provider', ''),
            (string) $request->input('document_id', ''),
            [
                'create' => $create,
                'days' => $request->input('days'),
                'place_type' => (string) $request->input('place_type', 'document'),
            ]
        );

        if (empty($result['ok'])) {
            $code = isset($result['error']) ? (string) $result['error'] : 'error';
            $messages = [
                'invalid_days' => __('Share duration must be 1 to 7 days.'),
                'collection_forbidden' => __('Collections cannot be shared with the customer.'),
                'missing_document' => __('Document required.'),
                'invalid_document' => __('Document required.'),
                'unsupported' => __('This provider cannot create customer shares.'),
                'no_access' => __('No access'),
                'no_connection' => __('Wiki base URL or team key is missing.'),
                'invalid_base_url' => __('Base URL must be an https URL with a host.'),
                'https_required' => __('Base URL must be an https URL with a host.'),
                'invalid_share_url' => __('Could not prepare customer link.'),
                'share_forbidden' => __('Cannot create a new share with this key.'),
                'http_403' => __('Cannot create a new share with this key.'),
                'authorization_error' => __('Cannot create a new share with this key.'),
                'share_failed' => __('Could not create share.'),
                'share_publish_failed' => __('Could not publish share.'),
            ];
            $msg = isset($messages[$code])
                ? $messages[$code]
                : (($code !== '' && $code !== 'error') ? $code : __('Could not prepare customer link.'));

            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => $msg,
                'error' => $code,
            ]));
        }

        if (!empty($result['needs_create'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'success',
                'needs_create' => true,
                'can_create' => !empty($result['can_create']),
                'default_days' => CustomerShare::DAYS_DEFAULT,
                'provider' => $result['provider'] ?? '',
                'team_id' => $result['team_id'] ?? 0,
                'document_id' => $result['document_id'] ?? '',
            ]));
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $baseUrl = InstanceSettings::baseUrl();
        $shareUrl = OutlineUrl::sanitizeStoredUrl($baseUrl, (string) ($result['url'] ?? ''));
        if ($shareUrl === '' || !OutlineUrl::sameOrigin($baseUrl, $shareUrl)) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Could not prepare customer link.'),
                'error' => 'invalid_share_url',
            ]));
        }

        $title = trim((string) $request->input('title', ''));
        $normalized = LinkInput::normalize(
            (string) ($result['provider'] ?? 'outline'),
            (string) ($result['document_id'] ?? ''),
            $title !== '' ? $title : (string) ($result['document_id'] ?? ''),
            $shareUrl,
            $baseUrl,
            $registry->choices()
        );
        $collection = $request->input('collection');
        if (is_string($collection)) {
            $collection = function_exists('mb_substr') ? mb_substr(trim($collection), 0, 255) : substr(trim($collection), 0, 255);
        } else {
            $collection = null;
        }
        $linkPayload = null;
        if (is_array($normalized)) {
            $link = WikiLink::linkOnce((int) $conversation->id, [
                'provider' => $normalized['provider'],
                'document_id' => $normalized['document_id'],
                'url' => $normalized['url'],
                'title' => $normalized['title'],
                'collection' => $collection,
            ]);
            $linkPayload = [
                'id' => (int) $link->id,
                'provider' => (string) $link->provider,
                'document_id' => (string) $link->document_id,
                'title' => (string) $link->title,
                'collection' => $link->collection,
                'url' => (string) $link->url,
            ];
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'needs_create' => false,
            'url' => $shareUrl,
            'expires_at' => $result['expires_at'] ?? null,
            'created' => !empty($result['created']),
            'allow_indexing' => !empty($result['allow_indexing']),
            'provider' => $result['provider'] ?? '',
            'team_id' => $result['team_id'] ?? 0,
            'document_id' => $result['document_id'] ?? '',
            'link' => $linkPayload,
        ]));
    }

    /**
     * Writable placement tree for free draft mode.
     */
    public function draftTree(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $teamId = (int) $request->input('team_id', 0);
        $resolved = $this->draftConnection($user, $teamId);
        if (!$resolved) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No access'),
            ]), 403);
        }

        if ($resolved['connection']['draft_mode'] !== DraftPlacement::MODE_FREE) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Tree only in free draft mode.'),
                'nodes' => [],
            ]));
        }

        $provider = $resolved['provider'];
        $tree = $provider->writableTree(InstanceSettings::baseUrl(), $resolved['connection']['api_key']);
        if (!empty($tree['error'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => (string) $tree['error'],
                'nodes' => [],
            ]));
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'nodes' => $tree['nodes'],
        ]));
    }

    /**
     * Create an unpublished draft for the ticket.
     */
    public function draftCreate(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $result = DraftCreate::run(
            $user,
            $conversation,
            (int) $request->input('team_id', 0),
            $request->input('place_type'),
            $request->input('place_id')
        );

        if (empty($result['ok'])) {
            $code = isset($result['error']) ? (string) $result['error'] : 'error';
            $messages = [
                'no_place' => __('Draft place is missing.'),
                'no_write' => __('No write access for this place.'),
                'place_required' => __('Choose a place for the draft.'),
                'no_mode' => __('Draft mode is not configured for this team.'),
                'no_connection' => __('Wiki base URL or team key is missing.'),
                'no_access' => __('No access'),
            ];
            $msg = isset($messages[$code]) ? $messages[$code] : ($result['msg'] ?? __('Could not create draft.'));

            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => $msg,
                'error' => $code,
            ]));
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'link' => $result['link'],
        ]));
    }

    /**
     * Internal note that deep-links into the wiki modal (hash href, no Outline URL).
     */
    public function note(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $title = trim((string) $request->input('title', ''));
        $documentId = trim((string) $request->input('document_id', ''));
        $provider = trim((string) $request->input('provider', 'outline'));
        $teamId = (int) $request->input('team_id', 0);
        if ($title === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Title required'),
            ]));
        }
        // Display title only — strip anything that looks like a URL.
        $title = preg_replace('#https?://\S+#i', '', $title);
        $title = trim(preg_replace('/\s+/u', ' ', (string) $title));
        if ($title === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Title required'),
            ]));
        }

        if ($documentId !== '') {
            /** @var ProviderRegistry $registry */
            $registry = app(ProviderRegistry::class);
            $normalized = LinkInput::normalize(
                $provider !== '' ? $provider : 'outline',
                $documentId,
                $title,
                (string) $request->input('url', ''),
                InstanceSettings::baseUrl(),
                $registry->choices()
            );
            if (!is_array($normalized)) {
                return response()->json(TeamAccess::scrubSecrets([
                    'status' => 'error',
                    'msg' => $normalized === 'unknown_provider' ? __('Unknown provider.') : __('Document required.'),
                    'error' => $normalized,
                ]));
            }
            $href = OutlineUrl::noteHref($normalized['provider'], $teamId, $normalized['document_id']);
            $body = '<a href="'.e($href).'">'.e($title).'</a>';
            WikiLink::linkOnce((int) $conversation->id, [
                'provider' => $normalized['provider'],
                'document_id' => $normalized['document_id'],
                'url' => $normalized['url'],
                'title' => $title,
                'collection' => $request->input('collection'),
            ]);
        } else {
            $body = e($title);
        }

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
     * @return array{connection:array,provider:object}|null
     */
    protected function draftConnection($user, $teamId)
    {
        $access = new TeamAccess(app(ProviderRegistry::class));
        foreach ($access->connectionsForUser($user) as $row) {
            if ((int) $row['team_id'] !== (int) $teamId) {
                continue;
            }
            $team = class_exists('\Team') ? \Team::findTeam((int) $teamId) : null;
            $full = $team ? TeamConnection::get($team) : null;
            if (!$full) {
                return null;
            }
            $provider = app(ProviderRegistry::class)->get($full['provider']);
            if (!$provider) {
                return null;
            }

            return [
                'connection' => array_merge($full, [
                    'team_id' => (int) $row['team_id'],
                    'team_name' => (string) $row['team_name'],
                ]),
                'provider' => $provider,
            ];
        }

        return null;
    }
}
