<?php

namespace Modules\Wiki\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Wiki\Support\CustomerShare;

class WikiLink extends Model
{
    protected $table = 'wiki_links';

    protected $fillable = [
        'conversation_id',
        'provider',
        'document_id',
        'url',
        'title',
        'collection',
    ];

    /**
     * @param int $conversationId
     * @return \Illuminate\Support\Collection
     */
    public static function forConversation($conversationId)
    {
        return static::where('conversation_id', (int) $conversationId)
            ->orderBy('id')
            ->get();
    }

    /**
     * Link once; a second call keeps the existing row.
     *
     * @param int $conversationId
     * @param array{provider:string,document_id:string,url?:string,title?:string,collection?:string} $data
     * @return WikiLink
     */
    public static function linkOnce($conversationId, array $data)
    {
        $existing = static::where('conversation_id', (int) $conversationId)
            ->where('provider', (string) $data['provider'])
            ->where('document_id', (string) $data['document_id'])
            ->first();
        if ($existing) {
            // Prefer a customer share URL (Outline /s/ or Docmost /share/) when provided later.
            if (!empty($data['url']) && CustomerShare::shouldUpgradeLinkUrl((string) $existing->url, (string) $data['url'])) {
                $existing->url = (string) $data['url'];
                if (isset($data['title']) && (string) $data['title'] !== '') {
                    $existing->title = (string) $data['title'];
                }
                $existing->save();
            }

            return $existing;
        }

        $row = new static();
        $row->conversation_id = (int) $conversationId;
        $row->provider = (string) $data['provider'];
        $row->document_id = (string) $data['document_id'];
        $row->url = isset($data['url']) ? (string) $data['url'] : '';
        $row->title = isset($data['title']) ? (string) $data['title'] : '';
        $row->collection = isset($data['collection']) ? (string) $data['collection'] : null;
        $row->save();

        return $row;
    }

    /**
     * @param int $conversationId
     * @param int $linkId
     * @return bool
     */
    public static function unlink($conversationId, $linkId)
    {
        return (bool) static::where('conversation_id', (int) $conversationId)
            ->where('id', (int) $linkId)
            ->delete();
    }
}
