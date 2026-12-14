<?php

namespace Modules\Wiki\Knowledge\Confluence;

use Modules\Wiki\Knowledge\SimpleHtmlRenderer;

/**
 * Rudimentary Confluence body rendering for beta.
 */
class ConfluenceRenderer
{
    /**
     * @param string $text HTML or storage/plain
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
