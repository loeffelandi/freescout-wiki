<?php

namespace Modules\Wiki\Support;

use Modules\Wiki\Entities\WikiLink;
use Modules\Wiki\Entities\WikiShareSend;

/**
 * When a customer reply is saved, mark same-origin HTTPS share URLs that appear in the body.
 */
class ShareSentMarker
{
    /**
     * @param \App\Conversation $conversation
     * @param \App\Thread $thread
     * @return void
     */
    public static function fromReply($conversation, $thread)
    {
        if (!$conversation || !$thread) {
            return;
        }
        // Only outbound customer messages, not internal notes.
        if (isset($thread->type) && (int) $thread->type === \App\Thread::TYPE_NOTE) {
            return;
        }

        $body = (string) $thread->body;
        if ($body === '') {
            return;
        }

        $baseUrls = self::baseUrlsForConversation($conversation);
        if (!$baseUrls) {
            return;
        }

        $links = WikiLink::forConversation((int) $conversation->id);
        $merged = [];
        $seen = [];
        foreach ($baseUrls as $baseUrl) {
            foreach (self::extractCandidates($body, $baseUrl, $links) as $cand) {
                $u = $cand['url'];
                if (isset($seen[$u])) {
                    continue;
                }
                $seen[$u] = true;
                $merged[] = $cand;
            }
        }
        if (!$merged) {
            return;
        }

        WikiShareSend::markUrlsInBody((int) $conversation->id, $body, $merged);
    }

    /**
     * HTTPS base URLs from mailbox teams' provider configs.
     *
     * @param \App\Conversation $conversation
     * @return array<int, string>
     */
    protected static function baseUrlsForConversation($conversation)
    {
        $urls = [];
        $mailbox = isset($conversation->mailbox) ? $conversation->mailbox : null;
        foreach (InboundSearch::teamsForMailbox($mailbox) as $team) {
            $connection = TeamConnection::get($team);
            if (!$connection) {
                continue;
            }
            $u = isset($connection['base_url']) ? (string) $connection['base_url'] : '';
            if ($u !== '' && InstanceSettings::isValidBaseUrl($u)) {
                $urls[$u] = true;
            }
        }

        return array_keys($urls);
    }

    /**
     * Collect same-origin HTTPS share URL candidates from existing links and reply body.
     *
     * @param string $body
     * @param string $baseUrl
     * @param iterable $links
     * @return array<int, array{provider:string,document_id:string,url:string,title:string}>
     */
    public static function extractCandidates($body, $baseUrl, $links = [])
    {
        if (!InstanceSettings::isValidBaseUrl($baseUrl)) {
            return [];
        }

        $candidates = [];
        $seenUrls = [];
        foreach ($links as $link) {
            $url = is_object($link) ? (string) $link->url : (string) ($link['url'] ?? '');
            if ($url === '' || strlen($url) > 512 || !OutlineUrl::sameOrigin($baseUrl, $url)) {
                continue;
            }
            if (strpos($url, '/s/') === false) {
                continue;
            }
            $seenUrls[$url] = true;
            $provider = is_object($link) ? (string) $link->provider : (string) ($link['provider'] ?? 'outline');
            $docId = is_object($link) ? (string) $link->document_id : (string) ($link['document_id'] ?? '');
            $title = is_object($link) ? (string) $link->title : (string) ($link['title'] ?? '');
            $candidates[] = [
                'provider' => substr($provider, 0, 32),
                'document_id' => substr($docId, 0, 64),
                'url' => $url,
                'title' => function_exists('mb_substr') ? mb_substr($title, 0, 255) : substr($title, 0, 255),
            ];
        }

        // Also catch same-origin HTTPS share URLs pasted without a prior wiki_links row.
        if (preg_match_all('#https://[^\s"\'<>]+/s/[A-Za-z0-9_-]+#', (string) $body, $m)) {
            foreach ($m[0] as $url) {
                if (isset($seenUrls[$url]) || strlen($url) > 512 || !OutlineUrl::sameOrigin($baseUrl, $url)) {
                    continue;
                }
                $seenUrls[$url] = true;
                $candidates[] = [
                    'provider' => 'outline',
                    'document_id' => 'url:'.substr(sha1($url), 0, 16),
                    'url' => $url,
                    'title' => '',
                ];
            }
        }

        return $candidates;
    }
}
