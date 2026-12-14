<?php

namespace Modules\Wiki\Knowledge\Outline;

use Modules\Wiki\Support\OutlineUrl;

/**
 * Outline-flavored Markdown → safe HTML for the ticket reader.
 *
 * FreeScout Helper::purifyHtml strips classes and many tags, so custom
 * blocks are restored after purify.
 */
class OutlineRenderer
{
    /** @var string */
    protected static $blockPrefix = 'WIKIBLK';

    /**
     * @param string $markdown
     * @return string sanitized HTML
     */
    public static function toHtml($markdown)
    {
        $markdown = (string) $markdown;
        if ($markdown === '') {
            return '';
        }

        $markdown = str_replace("\r\n", "\n", $markdown);
        self::$blockPrefix = 'WIKIBLK'.bin2hex(random_bytes(8)).'_';
        $blocks = [];
        // Fences first so code samples keep literal \n.
        $markdown = self::extractFenced($markdown, $blocks);
        // Soft break: backslash at end of line.
        $markdown = preg_replace("/\\\\\n/", "  \n", $markdown);
        // Literal "\n" (backslash + n) → real newline, outside code fences.
        $markdown = str_replace('\\n', "\n", $markdown);
        $markdown = self::extractNotices($markdown, $blocks);
        $markdown = self::extractTables($markdown, $blocks);
        $markdown = self::extractTasks($markdown, $blocks);
        $markdown = self::extractMentions($markdown, $blocks);
        $markdown = self::rewriteDocLinks($markdown);
        $markdown = self::extractDocChips($markdown, $blocks);

        if (!class_exists('\Parsedown')) {
            $html = nl2br(htmlspecialchars($markdown, ENT_QUOTES, 'UTF-8'), false);
        } else {
            $parser = new \Parsedown();
            $parser->setSafeMode(true);
            $parser->setBreaksEnabled(true);
            $html = $parser->text($markdown);
        }

        // Purifier strips class/aside/input/del — keep placeholders through purify.
        if (class_exists('\Helper') && method_exists('\Helper', 'purifyHtml')) {
            $html = \Helper::purifyHtml($html);
        }

        $html = self::restoreBlocks($html, $blocks);

        return $html;
    }

    /**
     * @param string $markdown
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function extractFenced($markdown, array &$blocks)
    {
        return preg_replace_callback(
            '/^```([a-zA-Z0-9_-]*)\s*\n(.*?)^```[ \t]*$/ms',
            function ($m) use (&$blocks) {
                $lang = strtolower($m[1]);
                $source = $m[2];
                if ($lang === 'mermaid' || $lang === 'mermaidjs') {
                    $html = '<div class="wiki-mermaid">'
                        .'<pre class="mermaid">'.htmlspecialchars(trim($source), ENT_QUOTES, 'UTF-8').'</pre>'
                        .'</div>';
                } else {
                    $class = $lang !== ''
                        ? ' class="language-'.htmlspecialchars($lang, ENT_QUOTES, 'UTF-8').'"'
                        : '';
                    $html = '<pre><code'.$class.'>'.htmlspecialchars($source, ENT_QUOTES, 'UTF-8').'</code></pre>';
                }

                return self::storeBlock($blocks, $html)."\n";
            },
            $markdown
        );
    }

    /**
     * @param string $markdown
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function extractNotices($markdown, array &$blocks)
    {
        return preg_replace_callback(
            '/^:::([a-zA-Z0-9_-]+)\s*\n(.*?)^:::\s*$/ms',
            function ($m) use (&$blocks) {
                $type = strtolower($m[1]);
                $allowed = ['info', 'tip', 'warning', 'success', 'error', 'note'];
                if (!in_array($type, $allowed, true)) {
                    $type = 'info';
                }
                $inner = trim($m[2]);
                $innerHtml = self::purifyFragment(self::parseInlineMarkdown($inner));
                $html = '<div class="wiki-notice wiki-notice-'.$type.'" data-notice="'.$type.'">'
                    .$innerHtml
                    .'</div>';

                return self::storeBlock($blocks, $html);
            },
            $markdown
        );
    }

    /**
     * @param string $markdown
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function extractTables($markdown, array &$blocks)
    {
        return preg_replace_callback(
            '/(?:^|\n)((?:\|[^\n]*\|\n)+)/',
            function ($m) use (&$blocks) {
                $chunk = trim($m[1]);
                $lines = preg_split('/\n/', $chunk);
                if (count($lines) < 2) {
                    return $m[0];
                }
                $sep = $lines[1];
                if (!preg_match('/^\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?\s*$/', $sep)) {
                    return $m[0];
                }

                $parseRow = function ($line) {
                    $line = trim($line);
                    $line = trim($line, '|');

                    return array_map('trim', explode('|', $line));
                };

                $header = $parseRow($lines[0]);
                $body = array_slice($lines, 2);
                $html = '<table class="wiki-table"><thead><tr>';
                foreach ($header as $cell) {
                    $html .= '<th>'.self::purifyFragment(self::escapeOrInline($cell)).'</th>';
                }
                $html .= '</tr></thead><tbody>';
                foreach ($body as $rowLine) {
                    if (trim($rowLine) === '') {
                        continue;
                    }
                    $cells = $parseRow($rowLine);
                    $html .= '<tr>';
                    foreach ($cells as $cell) {
                        $html .= '<td>'.self::purifyFragment(self::escapeOrInline($cell)).'</td>';
                    }
                    $html .= '</tr>';
                }
                $html .= '</tbody></table>';

                $prefix = ($m[0][0] === "\n") ? "\n" : '';

                return $prefix.self::storeBlock($blocks, $html)."\n";
            },
            $markdown
        );
    }

    /**
     * @param string $markdown
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function extractTasks($markdown, array &$blocks)
    {
        return preg_replace_callback(
            '/(?:^|\n)((?:[ \t]*[-*][ \t]+\[[ xX]\][ \t]+[^\n]*(?:\n|$))+)/',
            function ($m) use (&$blocks) {
                $chunk = $m[1];
                $lines = preg_split('/\n/', rtrim($chunk, "\n"));
                $html = '<ul class="wiki-task-list">';
                foreach ($lines as $line) {
                    if (!preg_match('/^[ \t]*[-*][ \t]+\[([ xX])\][ \t]+(.*)$/', $line, $tm)) {
                        continue;
                    }
                    $checked = strtolower($tm[1]) === 'x';
                    $label = self::purifyFragment(self::escapeOrInline($tm[2]));
                    $liClass = $checked ? 'wiki-task wiki-task-checked' : 'wiki-task';
                    $mark = $checked ? '☑' : '☐';
                    $html .= '<li class="'.$liClass.'">'
                        .'<span class="wiki-task-mark" aria-hidden="true">'.$mark.'</span> '
                        .$label
                        .'</li>';
                }
                $html .= '</ul>';
                $prefix = ($m[0][0] === "\n") ? "\n" : '';

                return $prefix.self::storeBlock($blocks, $html)."\n";
            },
            $markdown
        );
    }

    /**
     * Outline mention links: @[Name](mention://team/user/id)
     *
     * @param string $markdown
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function extractMentions($markdown, array &$blocks)
    {
        return preg_replace_callback(
            '/@\[([^\]]+)\]\(mention:\/\/[^)\s]+\)/',
            function ($m) use (&$blocks) {
                $name = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
                $html = '<span class="wiki-mention">@'.$name.'</span>';

                return self::storeBlock($blocks, $html);
            },
            $markdown
        );
    }

    /**
     * @param string $markdown
     * @return string
     */
    protected static function rewriteDocLinks($markdown)
    {
        $bases = self::wikiBaseUrls();

        return preg_replace_callback(
            '#\[([^\]]+)\]\((/doc/[^)\s]+|https?://[^)\s]+)\)#',
            function ($m) use ($bases) {
                $label = $m[1];
                $target = $m[2];
                $id = '';
                if (preg_match('#^/doc/(.+)$#', $target, $idMatch)) {
                    $id = trim($idMatch[1], "/ \t");
                } else {
                    foreach ($bases as $base) {
                        if ($base !== '' && OutlineUrl::sameOrigin($base, $target)) {
                            $path = parse_url($target, PHP_URL_PATH);
                            if (is_string($path) && preg_match('#/doc/([^/]+)$#', $path, $idMatch)) {
                                $id = trim($idMatch[1], "/ \t");
                            }
                            break;
                        }
                    }
                }
                if ($id === '') {
                    return $m[0];
                }
                $href = OutlineUrl::noteHref('outline', 0, $id);

                return '['.$label.']('.$href.')';
            },
            $markdown
        );
    }

    /**
     * HTTPS base URLs from named provider configs (legacy wiki.base_url as fallback).
     *
     * @return array<int, string>
     */
    protected static function wikiBaseUrls()
    {
        $urls = [];
        try {
            foreach (\Modules\Wiki\Support\ProviderConfigs::all() as $row) {
                if (!empty($row['base_url'])) {
                    $urls[] = (string) $row['base_url'];
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }
        if (!$urls) {
            try {
                $legacy = \Modules\Wiki\Support\InstanceSettings::baseUrl();
                if ($legacy !== '') {
                    $urls[] = $legacy;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        return $urls;
    }

    /**
     * Internal doc links as Outline-style chips.
     *
     * @param string $markdown
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function extractDocChips($markdown, array &$blocks)
    {
        return preg_replace_callback(
            '/\[([^\]]+)\]\((#wiki-doc\/[^)\s]+)\)/',
            function ($m) use (&$blocks) {
                $label = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
                $href = htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8');
                $html = '<a class="wiki-doc-chip" href="'.$href.'">'.$label.'</a>';

                return self::storeBlock($blocks, $html);
            },
            $markdown
        );
    }

    /**
     * @param string $text
     * @return string
     */
    protected static function parseInlineMarkdown($text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }
        if (!class_exists('\Parsedown')) {
            return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false);
        }
        $parser = new \Parsedown();
        $parser->setSafeMode(true);
        $parser->setBreaksEnabled(true);

        return $parser->text($text);
    }

    /**
     * @param string $cell
     * @return string
     */
    protected static function escapeOrInline($cell)
    {
        $cell = (string) $cell;
        if ($cell === '') {
            return '';
        }
        if (class_exists('\Parsedown')) {
            $parser = new \Parsedown();
            $parser->setSafeMode(true);

            return $parser->line($cell);
        }

        return htmlspecialchars($cell, ENT_QUOTES, 'UTF-8');
    }

    /**
     * FreeScout Purifier allows &lt;s&gt; but strips &lt;del&gt;.
     *
     * @param string $html
     * @return string
     */
    protected static function preferStrikeTag($html)
    {
        return str_ireplace(['<del>', '</del>'], ['<s>', '</s>'], (string) $html);
    }

    /**
     * @param string $html
     * @return string
     */
    protected static function purifyFragment($html)
    {
        $html = self::preferStrikeTag($html);
        if (class_exists('\Helper') && method_exists('\Helper', 'purifyHtml')) {
            $html = \Helper::purifyHtml($html);
            $html = self::preferStrikeTag($html);
        }

        return $html;
    }

    /**
     * @param array<string,string> $blocks
     * @param string $html
     * @return string placeholder
     */
    protected static function storeBlock(array &$blocks, $html)
    {
        $key = self::$blockPrefix.count($blocks).'X';
        $blocks[$key] = $html;

        return $key;
    }

    /**
     * @param string $html
     * @param array<string,string> $blocks
     * @return string
     */
    protected static function restoreBlocks($html, array $blocks)
    {
        if (!$blocks) {
            return $html;
        }
        uksort($blocks, function ($a, $b) {
            return strlen($b) - strlen($a);
        });
        foreach ($blocks as $key => $blockHtml) {
            $html = str_replace(
                ['<p>'.$key.'</p>', $key],
                $blockHtml,
                $html
            );
        }

        return $html;
    }
}
