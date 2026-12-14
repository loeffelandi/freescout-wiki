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
use Modules\Wiki\Support\WikiAsk;
use Modules\Wiki\Support\WikiAskCacheStore;
use Modules\Wiki\Support\WikiAskRunner;
use Modules\Wiki\Knowledge\CurlHttpTransport;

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
        $mailboxId = (int) $request->input('mailbox_id', 0);
        if ($deny = $this->mailboxIdDenied($conversation, $mailboxId)) {
            return $deny;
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

        $access = new TeamAccess($registry);
        $ticketConnections = $access->connectionsForTicket($user, $conversation);
        $connections = $access->readConnections($user, $teamId, $providerId, $mailboxId, $ticketConnections);
        if (!$connections) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No access'),
            ]), 403);
        }

        $baseUrl = !empty($connections[0]['base_url']) ? (string) $connections[0]['base_url'] : '';
        $result = $access->readFirstFromConnections($connections, $baseUrl, $provider, $documentId);
        if (isset($result['error'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => (string) $result['error'],
            ]));
        }

        $effectiveBase = !empty($result['base_url']) ? (string) $result['base_url'] : $baseUrl;
        $text = (string) $result['text'];
        $outlineUrl = OutlineUrl::absolute(
            $effectiveBase,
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
        $providerIn = (string) $request->input('provider', '');
        $teamIn = (int) $request->input('team_id', 0);
        $mailboxIn = (int) $request->input('mailbox_id', 0);
        if ($deny = $this->mailboxIdDenied($conversation, $mailboxIn)) {
            return $deny;
        }
        $baseUrl = self::baseUrlForUserProvider(auth()->user(), $providerIn, $teamIn, $mailboxIn, $conversation);
        $normalized = LinkInput::normalize(
            $providerIn,
            (string) $request->input('document_id', ''),
            (string) $request->input('title', ''),
            (string) $request->input('url', ''),
            $baseUrl,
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
            'collection' => LinkInput::normalizeCollection($request->input('collection')),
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
        $mailboxId = (int) $request->input('mailbox_id', 0);
        if ($deny = $this->mailboxIdDenied($conversation, $mailboxId)) {
            return $deny;
        }
        $result = CustomerShareAction::run(
            $user,
            (int) $request->input('team_id', 0),
            (string) $request->input('provider', ''),
            (string) $request->input('document_id', ''),
            [
                'create' => $create,
                'days' => $request->input('days'),
                'place_type' => (string) $request->input('place_type', 'document'),
            ],
            $conversation,
            $mailboxId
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
                'share_failed' => __('Could not create share.'),
                'share_publish_failed' => __('Could not publish share.'),
                'share_forbidden' => __('Cannot create a new share with this key.'),
                'http_403' => __('Cannot create a new share with this key.'),
                'authorization_error' => __('Cannot create a new share with this key.'),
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
                'share_expiry' => array_key_exists('share_expiry', $result) ? (bool) $result['share_expiry'] : true,
                'default_days' => CustomerShare::DAYS_DEFAULT,
                'provider' => $result['provider'] ?? '',
                'team_id' => $result['team_id'] ?? 0,
                'mailbox_id' => $result['mailbox_id'] ?? 0,
                'document_id' => $result['document_id'] ?? '',
            ]));
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $baseUrl = self::baseUrlForUserProvider(
            auth()->user(),
            (string) ($result['provider'] ?? ''),
            (int) ($result['team_id'] ?? 0),
            (int) ($result['mailbox_id'] ?? 0),
            $conversation
        );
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
        $collection = LinkInput::normalizeCollection($request->input('collection'));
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
            'mailbox_id' => $result['mailbox_id'] ?? 0,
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
        $mailboxId = (int) $request->input('mailbox_id', 0);
        if ($deny = $this->mailboxIdDenied($conversation, $mailboxId)) {
            return $deny;
        }
        $resolved = $this->draftConnection($user, $conversation, $teamId, $mailboxId);
        if (!$resolved) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No access'),
            ]), 403);
        }

        $provider = $resolved['provider'];
        $publishPolicy = InstanceSettings::teamDraftPublishPolicy($resolved['connection'], $provider);
        $editorSpec = method_exists($provider, 'draftEditorSpec') ? $provider->draftEditorSpec() : [
            'flavor' => 'gfm',
            'content_format' => 'markdown',
            'features' => [],
        ];
        $prefill = DraftCreate::prefill($conversation, $provider);
        if ($resolved['connection']['draft_mode'] !== DraftPlacement::MODE_FREE) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'success',
                'mode' => (string) $resolved['connection']['draft_mode'],
                'publish_policy' => $publishPolicy,
                'editor_spec' => $editorSpec,
                'nodes' => [],
                'prefill' => $prefill,
            ]));
        }

        $baseUrl = !empty($resolved['connection']['base_url'])
            ? (string) $resolved['connection']['base_url']
            : InstanceSettings::baseUrl();
        $tree = $provider->writableTree(
            $baseUrl,
            $resolved['connection']['api_key']
        );
        if (!empty($tree['error'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => (string) $tree['error'],
                'nodes' => [],
            ]));
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'mode' => DraftPlacement::MODE_FREE,
            'publish_policy' => $publishPolicy,
            'editor_spec' => $editorSpec,
            'nodes' => $tree['nodes'],
            'prefill' => $prefill,
        ]));
    }

    /**
     * Create a draft or published document for the ticket.
     */
    public function draftCreate(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $customTitle = $request->has('title') ? (string) $request->input('title') : null;
        $customText = $request->has('text') ? (string) $request->input('text') : null;
        $publish = filter_var($request->input('publish', false), FILTER_VALIDATE_BOOLEAN);

        $mailboxId = (int) $request->input('mailbox_id', 0);
        if ($deny = $this->mailboxIdDenied($conversation, $mailboxId)) {
            return $deny;
        }
        $result = DraftCreate::run(
            $user,
            $conversation,
            (int) $request->input('team_id', 0),
            $request->input('place_type'),
            $request->input('place_id'),
            $customTitle,
            $customText,
            $publish,
            $mailboxId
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
            'publish' => !empty($result['publish']),
            'link' => $result['link'],
        ]));
    }

    /**
     * Optional wiki-ask: rewrite question, search, answer from hits only.
     */
    public function ask(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        if (!InstanceSettings::hasAiEndpoint()) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('AI endpoint is not configured.'),
                'error' => 'ai_disabled',
            ]));
        }

        $fromTicket = filter_var($request->input('from_ticket', false), FILTER_VALIDATE_BOOLEAN);
        $force = filter_var($request->input('force', false), FILTER_VALIDATE_BOOLEAN);
        $thread = TicketPanel::latestCustomerThread($conversation);
        $threadId = $thread ? (int) $thread->id : 0;

        if ($fromTicket) {
            $question = WikiAsk::ticketQuestion(
                (string) $conversation->subject,
                $thread ? (string) ($thread->body ?: '') : ''
            );
        } else {
            $question = (string) $request->input('question', '');
        }
        $question = WikiAsk::capQuestion($question);
        if ($question === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Question required.'),
                'error' => 'missing_question',
            ]));
        }

        $connections = (new TeamAccess(app(ProviderRegistry::class)))->connectionsForTicket($user, $conversation);
        if (!$connections) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No wiki connection for this ticket.'),
                'error' => 'no_connection',
            ]));
        }

        $endpoint = InstanceSettings::aiEndpoint();
        $apiKey = InstanceSettings::aiApiKey();
        $model = InstanceSettings::aiModel();
        if ($model === '' || $apiKey === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('AI endpoint is not configured.'),
                'error' => 'ai_incomplete',
            ]));
        }

        $scopeHash = WikiAskCacheStore::scopeHashForConnections($connections);

        $result = WikiAskRunner::run(
            (int) $conversation->id,
            $scopeHash,
            [
                'from_ticket' => $fromTicket,
                'thread_id' => $threadId,
                'question' => $question,
                'force' => $force,
                'endpoint' => $endpoint,
                'api_key' => $apiKey,
                'model' => $model,
                'system_prompt' => InstanceSettings::effectiveAiSystemPrompt(),
            ],
            new CurlHttpTransport(),
            function ($searchQuery) use ($user, $conversation) {
                return TicketPanel::searchNow($user, $conversation, $searchQuery, false);
            },
            function ($hit) use ($user, $connections) {
                return self::documentTextForHit($user, $connections, $hit);
            }
        );

        if (($result['status'] ?? '') !== 'success') {
            $payload = $result;
            unset($payload['ai_error']);
            $payload['msg'] = __('Could not reach the AI endpoint.');

            return response()->json(TeamAccess::scrubSecrets($payload));
        }

        return response()->json(TeamAccess::scrubSecrets($result));
    }

    /**
     * Delete one cached Wiki Ask history entry within the caller's team scope.
     */
    public function askHistoryDelete(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        $key = trim((string) $request->input('request_hash', $request->input('key', $request->input('id', ''))));
        if ($key === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Question required.'),
                'error' => 'missing_key',
            ]));
        }

        $connections = (new TeamAccess(app(ProviderRegistry::class)))->connectionsForTicket($user, $conversation);
        $scopeHash = WikiAskCacheStore::scopeHashForConnections($connections);

        $deleted = WikiAskCacheStore::deleteForScope((int) $conversation->id, $scopeHash, $key);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'deleted' => (bool) $deleted,
        ]));
    }

    /**
     * Persist a wiki-ask answer as an internal note (never a customer reply).
     */
    public function askNote(Request $request)
    {
        $conversation = $this->conversationOrFail($request);
        $user = auth()->user();
        if (!InstanceSettings::hasAiEndpoint()) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('AI endpoint is not configured.'),
                'error' => 'ai_disabled',
            ]));
        }

        $answer = trim((string) $request->input('answer', ''));
        if ($answer === '') {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('Answer required.'),
                'error' => 'missing_answer',
            ]));
        }

        $sources = $request->input('sources', []);
        if (!is_array($sources)) {
            $sources = [];
        }
        $body = WikiAsk::noteHtml($answer, $sources);
        $conversation->createUserThread($user, $body, [
            'type' => Thread::TYPE_NOTE,
        ]);

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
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
        $mailboxId = (int) $request->input('mailbox_id', 0);
        if ($deny = $this->mailboxIdDenied($conversation, $mailboxId)) {
            return $deny;
        }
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
                self::baseUrlForUserProvider(
                    $user,
                    $provider !== '' ? $provider : 'outline',
                    $teamId,
                    $mailboxId,
                    $conversation
                ),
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
                'collection' => LinkInput::normalizeCollection($request->input('collection')),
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
     * Full article text for one search hit. Empty when the document cannot be read.
     *
     * @param mixed $user
     * @param array $connections
     * @param array $hit
     * @return string
     */
    protected static function documentTextForHit($user, #[\SensitiveParameter] array $connections, array $hit)
    {
        $providerId = trim((string) ($hit['provider'] ?? ''));
        $documentId = trim((string) ($hit['id'] ?? ''));
        if ($providerId === '' || $documentId === '') {
            return '';
        }
        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $provider = $registry->get($providerId);
        if (!$provider) {
            return '';
        }
        $access = new TeamAccess($registry);
        $result = $access->readFirst(
            $user,
            (string) ($hit['base_url'] ?? ''),
            $provider,
            (int) ($hit['team_id'] ?? 0),
            $providerId,
            $documentId,
            (int) ($hit['mailbox_id'] ?? 0),
            $connections
        );
        if (!is_array($result) || isset($result['error'])) {
            return '';
        }

        return isset($result['text']) ? (string) $result['text'] : '';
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
     * Resolve HTTPS base URL for a user's provider connection.
     *
     * @param mixed $user
     * @param string $providerId
     * @param int $teamId
     * @param int $mailboxId
     * @param mixed|null $conversation
     * @return string
     */
    protected static function baseUrlForUserProvider($user, $providerId, $teamId = 0, $mailboxId = 0, $conversation = null)
    {
        $access = new TeamAccess(app(ProviderRegistry::class));
        $list = $conversation
            ? $access->connectionsForTicket($user, $conversation)
            : $access->connectionsForUser($user);
        $providerId = trim((string) $providerId);
        if ($providerId !== '') {
            foreach ($access->readConnections($user, $teamId, $providerId, $mailboxId, $list) as $row) {
                if (!empty($row['base_url']) && InstanceSettings::isValidBaseUrl($row['base_url'])) {
                    return (string) $row['base_url'];
                }
            }
        }
        foreach ($list as $row) {
            if ((int) $mailboxId > 0 && (int) ($row['mailbox_id'] ?? 0) !== (int) $mailboxId) {
                continue;
            }
            if ((int) $teamId > 0 && (int) ($row['team_id'] ?? 0) !== (int) $teamId) {
                continue;
            }
            if (!empty($row['base_url']) && InstanceSettings::isValidBaseUrl($row['base_url'])) {
                return (string) $row['base_url'];
            }
        }

        return '';
    }

    /**
     * @param \App\User $user
     * @param mixed $conversation
     * @param int $teamId
     * @param int $mailboxId
     * @return array{connection:array,provider:object}|null
     */
    protected function draftConnection($user, $conversation, $teamId, $mailboxId = 0)
    {
        $access = new TeamAccess(app(ProviderRegistry::class));
        foreach ($access->connectionsForTicket($user, $conversation) as $row) {
            if ($mailboxId > 0) {
                if ((int) ($row['mailbox_id'] ?? 0) !== (int) $mailboxId) {
                    continue;
                }
            } elseif ((int) ($row['team_id'] ?? 0) !== (int) $teamId) {
                continue;
            }
            $full = TicketPanel::fullConnection($row);
            if (!$full) {
                return null;
            }
            $provider = app(ProviderRegistry::class)->get($full['provider']);
            if (!$provider) {
                return null;
            }

            return [
                'connection' => array_merge($full, [
                    'team_id' => (int) ($row['team_id'] ?? 0),
                    'mailbox_id' => (int) ($row['mailbox_id'] ?? 0),
                    'team_name' => (string) $row['team_name'],
                ]),
                'provider' => $provider,
            ];
        }

        return null;
    }

    /**
     * @param \App\Conversation $conversation
     * @param int $mailboxId
     * @return \Illuminate\Http\JsonResponse|null
     */
    protected function mailboxIdDenied($conversation, $mailboxId)
    {
        $mailboxId = (int) $mailboxId;
        if ($mailboxId <= 0) {
            return null;
        }
        $ticketMailboxId = (int) ($conversation->mailbox_id ?? 0);
        if ($ticketMailboxId <= 0 && isset($conversation->mailbox->id)) {
            $ticketMailboxId = (int) $conversation->mailbox->id;
        }
        if ($ticketMailboxId !== $mailboxId) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No access'),
            ]), 403);
        }

        return null;
    }
}
