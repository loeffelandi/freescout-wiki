<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\Outline\OutlineRenderer;

if (!class_exists('Parsedown')) {
    $candidates = [
        dirname(__DIR__).'/vendor/erusev/parsedown/Parsedown.php',
        '/www/html/overrides/erusev/parsedown/Parsedown.php',
        '/www/html/vendor/erusev/parsedown/Parsedown.php',
        dirname(__DIR__, 3).'/overrides/erusev/parsedown/Parsedown.php',
    ];
    foreach ($candidates as $path) {
        if (is_readable($path)) {
            require_once $path;
            break;
        }
    }
}

$fake = new FakeProvider();
expect('fake reader class', $fake->readerCssClass() === 'wiki-provider-fake');
$fakeHtml = $fake->renderHtml("a <b> & c\nline");
expect('fake escapes html', strpos($fakeHtml, '<b>') === false && strpos($fakeHtml, '&lt;b&gt;') !== false);
expect('fake nl2br', strpos($fakeHtml, '<br') !== false);

$outline = new OutlineProvider();
expect('outline reader class', $outline->readerCssClass() === 'wiki-provider-outline');
expect('outline instantiable render', is_string($outline->renderHtml('hi')));

$md = <<<'MD'
## Ziel

Diese Guideline beschreibt die Grundsätze.

---

# Verantwortlichkeit

Die Verantwortung liegt bei der **Unternehmensleitung**.

* der Erfüllung der Pflichten,
* der korrekten Vergütung.

Siehe [Richtlinie Arbeitszeiten](/doc/c45d8eb8-0256-4348-9966-5a73f29ff23b).
MD;

$html = OutlineRenderer::toHtml($md);
expect('renders heading', strpos($html, '<h2>') !== false || strpos($html, '<h1>') !== false);
expect('renders list', strpos($html, '<li>') !== false);
expect('renders bold', strpos($html, '<strong>') !== false);
expect('renders hr', strpos($html, '<hr') !== false);
expect('rewrites internal doc link', strpos($html, '#wiki-doc/') !== false && strpos($html, 'c45d8eb8-0256-4348-9966-5a73f29ff23b') !== false);
expect('no raw markdown heading left', strpos($html, '## Ziel') === false);
expect('empty stays empty', OutlineRenderer::toHtml('') === '');

$notice = OutlineRenderer::toHtml(":::info\n**Status:** 📌 **~~Planung~~** / 🛠️ **Umsetzung**\n:::\n");
expect('notice block', strpos($notice, 'wiki-notice') !== false);
expect('notice no raw fences', strpos($notice, ':::') === false);
expect('notice keeps status', strpos($notice, 'Status:') !== false);
expect('notice strikethrough', strpos($notice, '<s>') !== false || strpos($notice, '<del>') !== false);

$literal = OutlineRenderer::toHtml("line1\\nline2");
expect('literal backslash-n becomes break', strpos($literal, 'line1') !== false && strpos($literal, 'line2') !== false && strpos($literal, '\\n') === false);

$tasks = OutlineRenderer::toHtml("- [ ] open\n- [x] done\n");
expect('task list', strpos($tasks, 'wiki-task') !== false);
expect('task checked mark', strpos($tasks, '☑') !== false || strpos($tasks, 'wiki-task-checked') !== false);
expect('task no raw syntax', strpos($tasks, '- [ ]') === false);

$table = OutlineRenderer::toHtml("| A | B |\n| --- | --- |\n| 1 | 2 |\n");
expect('table tag', strpos($table, '<table') !== false);
expect('table cells', strpos($table, '<th>') !== false && strpos($table, '<td>') !== false);

$mention = OutlineRenderer::toHtml('@[Andreas Schäfer](mention://131d26f5-87c9-4854-a6f0-0d7910017864/user/04f78a8a-c6bb-4b54-a565-cdf6b376d47f)');
expect('mention pill', strpos($mention, 'wiki-mention') !== false && strpos($mention, 'Andreas Schäfer') !== false);
expect('mention no protocol', strpos($mention, 'mention://') === false);

$chip = OutlineRenderer::toHtml('[Head of IT](/doc/6627e0ee-17ea-4960-af96-d9117885db08)');
expect('doc chip', strpos($chip, 'wiki-doc-chip') !== false && strpos($chip, '#wiki-doc/') !== false);

$mermaid = OutlineRenderer::toHtml("```mermaidjs\ngraph TD\n  A-->B\n```\n");
expect('mermaid wrapper', strpos($mermaid, 'wiki-mermaid') !== false && strpos($mermaid, 'class="mermaid"') !== false);
expect('mermaid source kept', strpos($mermaid, 'A--&gt;B') !== false || strpos($mermaid, 'A-->B') !== false);
expect('mermaid no fence', strpos($mermaid, '```') === false);

$injected = OutlineRenderer::toHtml(":::info\nhello\n:::\n\n[click](https://example.com/?a=WIKIBLK0X)");
expect('placeholder stays literal', strpos($injected, 'WIKIBLK0X') !== false);
expect('placeholder does not break href', strpos($injected, 'href="https://example.com/?a=<') === false);

$unsafe = OutlineRenderer::toHtml(":::info\n<script>alert(1)</script>\n:::\n");
expect('notice escapes script', strpos($unsafe, '<script>') === false);

$code = OutlineRenderer::toHtml("```php\necho \"a\\nb\";\n```\n");
expect('code keeps backslash-n', strpos($code, '\\n') !== false || strpos($code, 'a\\nb') !== false);

$foreign = OutlineRenderer::toHtml('[ext](https://evil.example/doc/abc)');
expect('foreign doc link stays', strpos($foreign, 'https://evil.example/doc/abc') !== false && strpos($foreign, '#wiki-doc/') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All outline markdown checks passed\n";
