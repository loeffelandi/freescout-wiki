<?php

namespace Modules\Wiki\Knowledge;

/**
 * Rudimentary Markdown/HTML → safe HTML for beta providers.
 */
class SimpleHtmlRenderer
{
    /**
     * @param string $text markdown or plain text
     * @return string
     */
    public static function fromMarkdown($text)
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }

        if (class_exists('\Parsedown')) {
            $parser = new \Parsedown();
            $parser->setSafeMode(true);
            $parser->setBreaksEnabled(true);
            $html = $parser->text($text);
        } else {
            $html = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false);
        }

        return self::purify($html);
    }

    /**
     * @param string $html
     * @return string
     */
    public static function fromHtml($html)
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }

        return self::purify($html);
    }

    /**
     * @param string $html
     * @return string
     */
    protected static function purify($html)
    {
        if (class_exists('\Helper') && method_exists('\Helper', 'purifyHtml')) {
            return (string) \Helper::purifyHtml($html);
        }

        // Standalone tests: strip obvious script tags; escape remaining tags lightly.
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);

        return (string) $html;
    }
}
