<?php

namespace Modules\Wiki\Knowledge\Docmost;

use Modules\Wiki\Knowledge\SimpleHtmlRenderer;

/**
 * Rudimentary Docmost markdown rendering for beta.
 */
class DocmostRenderer
{
    /**
     * @param string $markdown
     * @return string
     */
    public static function toHtml($markdown)
    {
        return SimpleHtmlRenderer::fromMarkdown($markdown);
    }
}
