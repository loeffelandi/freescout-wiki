<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\WikiAsk;

expect(
    'prefill from body',
    WikiAsk::prefillQuestion('Betreff', "<p>Wie verlängere ich den Vertrag?</p>\n<p>--</p>\n<p>Signatur</p>") === 'Wie verlängere ich den Vertrag?'
);
expect('prefill falls back to subject', WikiAsk::prefillQuestion('Re: Vertrag', '') === 'Vertrag');

expect(
    'chat url appends completions',
    WikiAsk::chatCompletionsUrl('https://api.openai.com/v1') === 'https://api.openai.com/v1/chat/completions'
);
expect(
    'chat url keeps full path',
    WikiAsk::chatCompletionsUrl('https://api.openai.com/v1/chat/completions') === 'https://api.openai.com/v1/chat/completions'
);

$http = new FakeHttpTransport();
$http->responses['chat/completions'] = [
    'status' => 200,
    'body' => [
        'choices' => [
            ['message' => ['content' => 'Vertrag verlängern Frist']],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$rw = WikiAsk::rewriteQuery($http, 'https://api.example.com/v1', 'sk-test', 'gpt-test', 'Wie verlängere ich den Vertrag?');
expect('rewrite returns query', ($rw['query'] ?? '') === 'Vertrag verlängern Frist');
expect('rewrite used bearer key', ($http->calls[0]['api_key'] ?? '') === 'sk-test');
expect('rewrite system does not answer', strpos(json_encode($http->calls[0]['body']), 'Do not answer') !== false);

$http2 = new FakeHttpTransport();
$http2->responses['chat/completions'] = [
    'status' => 200,
    'body' => [
        'choices' => [
            ['message' => ['content' => "Antwort aus dem Wiki.\n- Guideline Vertrag"]],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$hits = [
    [
        'id' => 'doc-1',
        'title' => 'Guideline Vertrag',
        'snippet' => 'Verlängerung drei Monate vorher.',
        'provider' => 'outline',
        'team_id' => 7,
        'url' => '/doc/doc-1',
    ],
];
$ans = WikiAsk::completeAnswer($http2, 'https://api.example.com/v1', 'sk-test', 'gpt-test', 'Wie verlängern?', $hits);
expect('answer ok', strpos($ans['answer'] ?? '', 'Antwort aus dem Wiki') === 0);
$sources = WikiAsk::sourceList($hits);
expect('sources from hits', count($sources) === 1 && $sources[0]['id'] === 'doc-1' && $sources[0]['team_id'] === 7);

$empty = WikiAsk::answer('Frage', [], $http2, 'https://api.example.com/v1', 'sk-test', 'gpt-test');
expect('empty hits says nothing found', !empty($empty['ok']) && !empty($empty['empty']) && ($empty['answer'] ?? '') !== '');

$failHttp = new FakeHttpTransport();
$failHttp->responses['chat/completions'] = [
    'status' => 500,
    'body' => ['error' => 'boom'],
    'raw' => '',
    'error' => null,
];
$fail = WikiAsk::rewriteQuery($failHttp, 'https://api.example.com/v1', 'sk-test', 'gpt-test', 'x');
expect('endpoint failure surfaces', isset($fail['error']));

$note = WikiAsk::noteHtml("Zeile eins\nZeile zwei", $sources);
expect('note is html note not reply marker', strpos($note, 'Zeile eins') !== false && strpos($note, '#wiki-doc/') !== false);
expect('note escapes raw html', strpos(WikiAsk::noteHtml('<script>x</script>', []), '<script>') === false);

// Task 1.2: ask/search path must not reference FreeScout AiIntegration classes.
$askPathFiles = [
    dirname(__DIR__).'/Support/WikiAsk.php',
    dirname(__DIR__).'/Http/Controllers/WikiTicketController.php',
    dirname(__DIR__).'/Support/InboundSearch.php',
];
$aiHits = 0;
foreach ($askPathFiles as $file) {
    $src = (string) file_get_contents($file);
    if (preg_match('/Modules\\\\AiIntegration|\\\\AiIntegration\\\\|aiintegration\./i', $src)) {
        $aiHits++;
    }
}
expect('no AiIntegration module calls in ask path', $aiHits === 0);

expect('ai endpoint https only', InstanceSettings::isValidAiEndpoint('https://api.openai.com/v1'));
expect('ai endpoint http rejected', InstanceSettings::isValidAiEndpoint('http://api.openai.com/v1') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki ask checks passed\n";
