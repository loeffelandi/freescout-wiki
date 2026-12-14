<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Knowledge\ProviderRegistry;

/**
 * Creates an unpublished wiki draft from a ticket and links it.
 */
class DraftCreate
{
    /**
     * Build default prefill title, markdown text, and safe HTML for a ticket draft.
     *
     * @param \App\Conversation $conversation
     * @param object|null $provider KnowledgeProvider instance
     * @return array{title:string,text:string,html:string}
     */
    public static function prefill($conversation, $provider = null)
    {
        $thread = TicketPanel::latestCustomerThread($conversation);
        $mailBody = $thread ? (string) $thread->body : '';
        $title = DraftPlacement::draftTitle((string) $conversation->subject);
        $ticketUrl = method_exists($conversation, 'url') ? (string) $conversation->url() : '';
        $customerEmail = (string) $conversation->customer_email;
        $text = DraftPlacement::draftText($ticketUrl, $customerEmail, $mailBody);
        $html = '';
        if ($provider && method_exists($provider, 'renderHtml')) {
            $html = (string) $provider->renderHtml($text);
        } else {
            $html = '<p>'.nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false).'</p>';
        }

        return [
            'title' => $title,
            'text' => $text,
            'html' => $html,
        ];
    }

    /**
     * @param \App\User $user
     * @param \App\Conversation $conversation
     * @param int $teamId
     * @param string|null $placeType for free mode
     * @param string|null $placeId for free mode
     * @param string|null $customTitle optional user-edited title
     * @param string|null $customText optional user-edited markdown body
     * @param bool $publish true to publish immediately, false to keep as unpublished draft
     * @return array{ok:bool, link?:array, publish?:bool, error?:string, msg?:string}
     */
    public static function run(
        $user,
        $conversation,
        $teamId,
        $placeType = null,
        $placeId = null,
        $customTitle = null,
        $customText = null,
        $publish = false,
        $mailboxId = 0
    ) {
        $access = new TeamAccess(app(ProviderRegistry::class));
        $connection = null;
        $mailboxId = (int) $mailboxId;
        $teamId = (int) $teamId;
        if ($mailboxId > 0
            && $conversation
            && (int) ($conversation->mailbox_id ?? ($conversation->mailbox->id ?? 0)) !== $mailboxId) {
            return ['ok' => false, 'error' => 'no_access', 'msg' => 'no_access'];
        }
        foreach ($access->connectionsForTicket($user, $conversation) as $row) {
            if ($mailboxId > 0) {
                if ((int) ($row['mailbox_id'] ?? 0) !== $mailboxId) {
                    continue;
                }
            } elseif ((int) ($row['team_id'] ?? 0) !== $teamId) {
                continue;
            }
            $full = TicketPanel::fullConnection($row);
            if (!$full) {
                continue;
            }
            $connection = array_merge($full, [
                'team_id' => (int) ($row['team_id'] ?? 0),
                'mailbox_id' => (int) ($row['mailbox_id'] ?? 0),
                'team_name' => (string) $row['team_name'],
            ]);
            break;
        }
        if (!$connection) {
            return ['ok' => false, 'error' => 'no_access', 'msg' => 'no_access'];
        }

        $baseUrl = !empty($connection['base_url']) ? (string) $connection['base_url'] : InstanceSettings::baseUrl();
        if ($baseUrl === '' || !InstanceSettings::isValidBaseUrl($baseUrl)) {
            return ['ok' => false, 'error' => 'no_connection', 'msg' => 'no_connection'];
        }

        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $provider = $registry->get($connection['provider']);
        if (!$provider) {
            return ['ok' => false, 'error' => 'unknown_provider', 'msg' => 'unknown_provider'];
        }

        $cap = DraftPlacement::capability($connection, $provider, $baseUrl);
        if (!$cap['can_create']) {
            return [
                'ok' => false,
                'error' => $cap['block_reason'] ?: 'blocked',
                'msg' => $cap['block_reason'] ?: 'blocked',
            ];
        }

        $mode = $connection['draft_mode'];
        $collectionId = null;
        $parentDocumentId = null;

        if ($mode === DraftPlacement::MODE_FIXED) {
            $resolved = self::resolvePlace(
                $provider,
                $baseUrl,
                $connection['api_key'],
                $connection['draft_place_type'],
                $connection['draft_place_id']
            );
        } else {
            $type = trim((string) $placeType);
            $id = trim((string) $placeId);
            if ($id === '' || ($type !== DraftPlacement::PLACE_COLLECTION && $type !== DraftPlacement::PLACE_DOCUMENT)) {
                return ['ok' => false, 'error' => 'place_required', 'msg' => 'place_required'];
            }
            if (!$provider->canWritePlace($baseUrl, $connection['api_key'], $type, $id)) {
                return ['ok' => false, 'error' => 'no_write', 'msg' => 'no_write'];
            }
            $resolved = self::resolvePlace($provider, $baseUrl, $connection['api_key'], $type, $id);
        }

        if (!$resolved) {
            return ['ok' => false, 'error' => 'no_write', 'msg' => 'no_write'];
        }
        $collectionId = $resolved['collection_id'];
        $parentDocumentId = $resolved['parent_document_id'];

        $prefill = self::prefill($conversation);
        $titleInput = $customTitle !== null ? trim((string) $customTitle) : '';
        if ($titleInput !== '') {
            $title = function_exists('mb_substr')
                ? mb_substr($titleInput, 0, 255, 'UTF-8')
                : substr($titleInput, 0, 255);
        } else {
            $title = $prefill['title'];
        }
        $text = $customText !== null ? (string) $customText : $prefill['text'];
        $spec = method_exists($provider, 'draftEditorSpec') ? $provider->draftEditorSpec() : [];
        $contentFormat = isset($spec['content_format']) ? (string) $spec['content_format'] : 'markdown';
        $policy = InstanceSettings::teamDraftPublishPolicy($connection, $provider);
        $shouldPublish = InstanceSettings::resolvePublishFlag($policy, (bool) $publish);

        $result = $provider->createDraft($baseUrl, $connection['api_key'], [
            'title' => $title,
            'text' => $text,
            'content_format' => $contentFormat,
            'collection_id' => $collectionId,
            'parent_document_id' => $parentDocumentId,
            'publish' => $shouldPublish,
        ]);
        if (isset($result['error'])) {
            return [
                'ok' => false,
                'error' => (string) $result['error'],
                'msg' => (string) $result['error'],
            ];
        }

        $url = OutlineUrl::absolute(
            $baseUrl,
            isset($result['url']) ? (string) $result['url'] : '',
            isset($result['id']) ? (string) $result['id'] : ''
        );

        $link = WikiLink::linkOnce((int) $conversation->id, [
            'provider' => $connection['provider'],
            'document_id' => (string) $result['id'],
            'url' => $url,
            'title' => isset($result['title']) ? (string) $result['title'] : $title,
            'collection' => $collectionId,
        ]);

        return [
            'ok' => true,
            'publish' => $shouldPublish,
            'link' => [
                'id' => (int) $link->id,
                'provider' => (string) $link->provider,
                'document_id' => (string) $link->document_id,
                'title' => (string) $link->title,
                'collection' => $link->collection,
                'url' => (string) $link->url,
                'base_url' => $baseUrl,
            ],
        ];
    }

    /**
     * @param object $provider
     * @param string $baseUrl
     * @param string $apiKey
     * @param string $type
     * @param string $id
     * @return array{collection_id:string,parent_document_id:?string}|null
     */
    protected static function resolvePlace($provider, $baseUrl, #[\SensitiveParameter] $apiKey, $type, $id)
    {
        if ($type === DraftPlacement::PLACE_COLLECTION) {
            return [
                'collection_id' => (string) $id,
                'parent_document_id' => null,
            ];
        }
        if ($type !== DraftPlacement::PLACE_DOCUMENT) {
            return null;
        }

        $info = $provider->read($baseUrl, $apiKey, $id);
        if (isset($info['error'])) {
            return null;
        }
        $collectionId = isset($info['collection_id']) ? (string) $info['collection_id'] : '';
        if ($collectionId === '') {
            return null;
        }

        return [
            'collection_id' => $collectionId,
            'parent_document_id' => (string) $id,
        ];
    }
}
