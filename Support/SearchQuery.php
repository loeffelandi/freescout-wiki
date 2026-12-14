<?php

namespace Modules\Wiki\Support;

/**
 * Builds a short fulltext query from subject and customer mail body.
 */
class SearchQuery
{
    const MAX_WORDS = 12;

    /**
     * @param string $subject
     * @param string $bodyHtmlOrText
     * @return string
     */
    public static function fromMail($subject, $bodyHtmlOrText)
    {
        $subject = self::cleanSubject((string) $subject);
        $body = self::stripBody((string) $bodyHtmlOrText);
        if ($body === '') {
            return $subject;
        }
        $words = preg_split('/\s+/u', $body, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($words)) {
            return $subject;
        }
        $words = array_slice($words, 0, self::MAX_WORDS);
        $fromBody = implode(' ', $words);
        if ($subject === '') {
            return $fromBody;
        }
        if ($fromBody === '') {
            return $subject;
        }

        return trim($subject.' '.$fromBody);
    }

    /**
     * @param string $subject
     * @return string
     */
    public static function cleanSubject($subject)
    {
        $subject = trim(preg_replace('/^(re|aw|fw|fwd)\s*:\s*/iu', '', $subject));

        return trim(preg_replace('/\s+/u', ' ', $subject));
    }

    /**
     * Drop HTML, signatures and quoted history.
     *
     * @param string $body
     * @return string
     */
    public static function stripBody($body)
    {
        $text = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);
        $kept = [];
        foreach ($lines as $line) {
            $trim = ltrim($line);
            if ($trim === '') {
                if ($kept) {
                    break;
                }
                continue;
            }
            // Quoted history.
            if (isset($trim[0]) && $trim[0] === '>') {
                break;
            }
            if (preg_match('/^on .+ wrote:\s*$/iu', $trim)) {
                break;
            }
            if (preg_match('/^am .+ schrieb/iu', $trim)) {
                break;
            }
            // Signature markers.
            if ($trim === '--' || $trim === '-- ') {
                break;
            }
            if (preg_match('/^sent from my /iu', $trim)) {
                break;
            }
            if (preg_match('/^get outlook for /iu', $trim)) {
                break;
            }
            $kept[] = trim($line);
        }
        $out = trim(preg_replace('/\s+/u', ' ', implode(' ', $kept)));

        return $out;
    }
}
