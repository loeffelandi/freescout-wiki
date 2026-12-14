<?php

namespace Modules\Wiki\Support;

/**
 * Team draft mode (fixed|free) helpers: validate, title/body, capability.
 */
class DraftPlacement
{
    const MODE_FIXED = 'fixed';
    const MODE_FREE = 'free';

    const PLACE_COLLECTION = 'collection';
    const PLACE_DOCUMENT = 'document';

    const TITLE_MAX = 100;

    /**
     * @param string $mode
     * @return bool
     */
    public static function isValidMode($mode)
    {
        return $mode === self::MODE_FIXED || $mode === self::MODE_FREE;
    }

    /**
     * Normalize place fields for storage. Empty place when free.
     *
     * @param string $mode
     * @param string $placeType
     * @param string $placeId
     * @return array{mode:string,place_type:string,place_id:string}|string error code
     */
    public static function normalize($mode, $placeType, $placeId)
    {
        $mode = trim((string) $mode);
        $placeType = trim((string) $placeType);
        $placeId = trim((string) $placeId);

        if (!self::isValidMode($mode)) {
            return 'invalid_mode';
        }

        if ($mode === self::MODE_FREE) {
            return [
                'mode' => self::MODE_FREE,
                'place_type' => '',
                'place_id' => '',
            ];
        }

        if ($placeId === '') {
            return 'fixed_requires_place';
        }
        if ($placeType !== self::PLACE_COLLECTION && $placeType !== self::PLACE_DOCUMENT) {
            return 'invalid_place';
        }

        return [
            'mode' => self::MODE_FIXED,
            'place_type' => $placeType,
            'place_id' => $placeId,
        ];
    }

    /**
     * @param string $subject
     * @return string
     */
    public static function draftTitle($subject)
    {
        $title = SearchQuery::cleanSubject((string) $subject);
        if ($title === '') {
            $title = 'Draft';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($title, 0, self::TITLE_MAX, 'UTF-8');
        }

        return substr($title, 0, self::TITLE_MAX);
    }

    /**
     * Markdown body for a ticket draft: clickable ticket link, customer, cleaned last customer mail.
     *
     * @param string $ticketUrl
     * @param string $customerEmail
     * @param string $lastMailHtmlOrText
     * @return string
     */
    public static function draftText($ticketUrl, $customerEmail, $lastMailHtmlOrText)
    {
        $raw = (string) $lastMailHtmlOrText;
        // Strip non-content HTML blocks before extracting text.
        $raw = preg_replace('#<(style|script|head)\b[^>]*>.*?</\1>#is', '', $raw);
        // Preserve table cell separation within a row and block line breaks before stripping tags.
        $raw = preg_replace('#</(td|th)\s*>\s*<(td|th)\b#i', ' | <$2', (string) $raw);
        $raw = preg_replace('#<br\s*/?>#i', "\n", (string) $raw);
        $raw = preg_replace('#</(p|div|tr|li|h[1-6]|blockquote|section|article|header|footer)\s*>#i', "\n", (string) $raw);

        $plain = html_entity_decode(strip_tags((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = str_replace("\xC2\xA0", ' ', $plain);
        $plain = preg_replace("/\r\n|\r/", "\n", $plain);

        // Trim every line so HTML indentation never turns into a 4-space Markdown code block.
        $cleanLines = [];
        foreach (explode("\n", (string) $plain) as $line) {
            $line = preg_replace('/[ \t]+/', ' ', trim($line));
            $line = trim((string) $line, " \t|");
            $line = preg_replace('/\s*\|\s*(\|\s*)+/', ' | ', (string) $line);
            $cleanLines[] = trim((string) $line);
        }
        $plain = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $cleanLines)));

        $url = trim((string) $ticketUrl);
        if (preg_match('#^https?://#i', $url)) {
            $safeUrl = str_replace(['(', ')', ' '], ['%28', '%29', '%20'], $url);
            $ticketLine = '- **Ticket:** ['.$url.']('.$safeUrl.')';
        } else {
            $ticketLine = '- **Ticket:** '.$url;
        }

        $quoteSource = $plain !== '' ? $plain : '(empty)';
        $quotedLines = [];
        foreach (explode("\n", $quoteSource) as $qLine) {
            $quotedLines[] = $qLine !== '' ? '> '.$qLine : '>';
        }

        $lines = [
            $ticketLine,
            '- **Customer:** '.trim((string) $customerEmail),
            '',
            '---',
            '',
            '### Last customer message',
            '',
            implode("\n", $quotedLines),
        ];

        return implode("\n", $lines);
    }

    /**
     * Assess whether this team connection may create a draft (without creating).
     *
     * @param array $connection from TeamConnection::get + team_id/team_name
     * @param \Modules\Wiki\Knowledge\KnowledgeProvider $provider
     * @param string $baseUrl
     * @return array{team_id:int,team_name:string,mode:string,can_create:bool,block_reason:?string,place:?array{type:string,id:string}}
     */
    public static function capability(#[\SensitiveParameter] array $connection, $provider, $baseUrl)
    {
        $mode = isset($connection['draft_mode']) ? (string) $connection['draft_mode'] : '';
        $teamId = isset($connection['team_id']) ? (int) $connection['team_id'] : 0;
        $teamName = isset($connection['team_name']) ? (string) $connection['team_name'] : (string) $teamId;
        $base = [
            'team_id' => $teamId,
            'team_name' => $teamName,
            'mode' => $mode,
            'can_create' => false,
            'block_reason' => null,
            'place' => null,
        ];

        if (!self::isValidMode($mode)) {
            $base['block_reason'] = 'no_mode';

            return $base;
        }

        $apiKey = isset($connection['api_key']) ? (string) $connection['api_key'] : '';
        if ($apiKey === '' || $baseUrl === '') {
            $base['block_reason'] = 'no_connection';

            return $base;
        }

        if ($mode === self::MODE_FIXED) {
            $type = isset($connection['draft_place_type']) ? (string) $connection['draft_place_type'] : '';
            $id = isset($connection['draft_place_id']) ? (string) $connection['draft_place_id'] : '';
            if ($id === '' || ($type !== self::PLACE_COLLECTION && $type !== self::PLACE_DOCUMENT)) {
                $base['block_reason'] = 'no_place';

                return $base;
            }
            $base['place'] = ['type' => $type, 'id' => $id];
            if (!$provider->canWritePlace($baseUrl, $apiKey, $type, $id)) {
                $base['block_reason'] = 'no_write';

                return $base;
            }
            $base['can_create'] = true;

            return $base;
        }

        if (!$provider->hasWritableCollection($baseUrl, $apiKey)) {
            $base['block_reason'] = 'no_write';

            return $base;
        }
        $base['can_create'] = true;

        return $base;
    }
}
