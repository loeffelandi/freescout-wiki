<?php

namespace Modules\Wiki\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Marks that a customer share URL was actually sent in a reply on this ticket.
 */
class WikiShareSend extends Model
{
    protected $table = 'wiki_share_sends';

    protected $fillable = [
        'conversation_id',
        'provider',
        'document_id',
        'url',
        'title',
        'sent_at',
    ];

    protected $dates = [
        'sent_at',
    ];

    /**
     * @param int $conversationId
     * @return \Illuminate\Support\Collection
     */
    public static function sentForConversation($conversationId)
    {
        return static::where('conversation_id', (int) $conversationId)
            ->whereNotNull('sent_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Remember a share was included in a saved customer reply.
     *
     * @param int $conversationId
     * @param array{provider:string,document_id:string,url:string,title?:string} $data
     * @return WikiShareSend
     */
    public static function markSent($conversationId, array $data)
    {
        $url = trim((string) ($data['url'] ?? ''));
        if ($url === '' || strlen($url) > 512 || !preg_match('#^https://#i', $url)) {
            return null;
        }
        $provider = substr(trim((string) ($data['provider'] ?? '')), 0, 32);
        $documentId = substr(trim((string) ($data['document_id'] ?? '')), 0, 64);
        if ($provider === '' || $documentId === '') {
            return null;
        }

        $row = static::where('conversation_id', (int) $conversationId)
            ->where('provider', $provider)
            ->where('document_id', $documentId)
            ->first();
        if (!$row) {
            $row = new static();
            $row->conversation_id = (int) $conversationId;
            $row->provider = $provider;
            $row->document_id = $documentId;
        }
        $row->url = $url;
        if (isset($data['title'])) {
            $title = trim((string) $data['title']);
            $row->title = function_exists('mb_substr') ? mb_substr($title, 0, 255) : substr($title, 0, 255);
        }
        $row->sent_at = $row->freshTimestamp();
        $row->save();

        return $row;
    }

    /**
     * Scan a saved reply body for known share URLs and mark them sent.
     *
     * @param int $conversationId
     * @param string $bodyHtml
     * @param array<int, array{provider:string,document_id:string,url:string,title?:string}> $candidates
     * @return int number marked
     */
    public static function markUrlsInBody($conversationId, $bodyHtml, array $candidates)
    {
        $n = 0;
        foreach ($candidates as $cand) {
            $url = isset($cand['url']) ? (string) $cand['url'] : '';
            if ($url === '' || strpos((string) $bodyHtml, $url) === false) {
                continue;
            }
            if (self::markSent($conversationId, $cand)) {
                $n++;
            }
        }

        return $n;
    }
}
