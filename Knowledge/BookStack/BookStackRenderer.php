<?php

namespace Modules\Wiki\Knowledge\BookStack;

use Modules\Wiki\Knowledge\SimpleHtmlRenderer;

/**
 * Rudimentary BookStack HTML/markdown rendering for beta.
 */
class BookStackRenderer
{
    /**
     * @param string $text
     * @return string
     */
    public static function toHtml($text)
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }
        if (preg_match('/<[a-z][\s\S]*>/i', $text)) {
            return SimpleHtmlRenderer::fromHtml($text);
        }

        return SimpleHtmlRenderer::fromMarkdown($text);
    }
}
