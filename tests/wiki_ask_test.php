<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeHttpTransport;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\WikiAsk;
use Modules\Wiki\Support\WikiAskCacheStore;
use Modules\Wiki\Support\WikiAskRunner;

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

expect(
    'prefill from body',
    WikiAsk::prefillQuestion('Betreff', "<p>Wie verlängere ich den Vertrag?</p>\n<p>--</p>\n<p>Signatur</p>") === 'Wie verlängere ich den Vertrag?'
);
expect('prefill falls back to subject', WikiAsk::prefillQuestion('Re: Vertrag', '') === 'Vertrag');
expect(
    'ticket question combines subject and body',
    WikiAsk::ticketQuestion('Re: Vertrag', '<p>Wie verlängere ich?</p>') === "Vertrag\n\nWie verlängere ich?"
);
expect(
    'ticket question avoids duplicate subject',
    WikiAsk::ticketQuestion('Vertrag', '<p>Vertrag verlängern?</p>') === 'Vertrag verlängern?'
);

expect(
    'chat url appends completions',
    WikiAsk::chatCompletionsUrl('https://api.openai.com/v1') === 'https://api.openai.com/v1/chat/completions'
);
expect(
    'chat url keeps full path',
    WikiAsk::chatCompletionsUrl('https://api.openai.com/v1/chat/completions') === 'https://api.openai.com/v1/chat/completions'
);
expect(
    'models url appends models',
    WikiAsk::modelsUrl('https://api.openai.com/v1') === 'https://api.openai.com/v1/models'
);
expect(
    'models url strips chat completions',
    WikiAsk::modelsUrl('https://api.openai.com/v1/chat/completions') === 'https://api.openai.com/v1/models'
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
$ans = WikiAsk::completeAnswer($http2, 'https://api.example.com/v1', 'sk-test', 'gpt-test', 'Wie verlängern?', $hits, 'Antworte in Stichpunkten.');
expect('answer ok', strpos($ans['answer'] ?? '', 'Antwort aus dem Wiki') === 0);
$sentSystem = $http2->calls[0]['body']['messages'][0]['content'] ?? '';
expect('custom system prompt forwarded', strpos($sentSystem, 'Antworte in Stichpunkten.') !== false);
expect('grounding kept with custom prompt', strpos($sentSystem, 'Do not invent documents') !== false);
expect('no duplicate bibliography instruction', strpos($sentSystem, 'Do not append a bibliography') !== false);

$hits[0]['base_url'] = 'https://wiki.example.com';
$sources = WikiAsk::sourceList($hits);
expect(
    'sources from hits',
    count($sources) === 1
    && $sources[0]['id'] === 'doc-1'
    && $sources[0]['team_id'] === 7
    && ($sources[0]['open_url'] ?? '') === 'https://wiki.example.com/doc/doc-1'
);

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

$note = WikiAsk::noteHtml("## Ergebnis\n\nZeile eins\n- **Punkt A**", $sources);
expect('note is html note not reply marker', strpos($note, 'Zeile eins') !== false && strpos($note, '#wiki-doc/') !== false);
expect('note formats markdown', strpos($note, '<h2>Ergebnis</h2>') !== false && strpos($note, '<strong>Punkt A</strong>') !== false);
expect('answerHtml formats lists', strpos(WikiAsk::answerHtml("- Punkt 1\n- Punkt 2"), '<li>Punkt 1</li>') !== false);
expect('note escapes raw html', strpos(WikiAsk::noteHtml('<script>x</script>', []), '<script>') === false);
expect('default system prompt non-empty', InstanceSettings::defaultAiSystemPrompt() !== '');

// Task 1.2: ask/search path must not reference FreeScout AiIntegration classes.
$askPathFiles = [
    dirname(__DIR__).'/Support/WikiAsk.php',
    dirname(__DIR__).'/Support/WikiAskRunner.php',
    dirname(__DIR__).'/Support/WikiAskCacheStore.php',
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

$modelsHttp = new FakeHttpTransport();
$modelsHttp->responses['https://api.example.com/v1/models'] = [
    'status' => 200,
    'body' => [
        'data' => [
            ['id' => 'gpt-test'],
            ['id' => 'models/gemini-flash'],
            ['id' => 'gpt-test'],
        ],
    ],
    'raw' => '',
    'error' => null,
];
$listed = WikiAsk::listModels($modelsHttp, 'https://api.example.com/v1', 'sk-test');
expect('list models ok', !empty($listed['ok']) && ($listed['models'] ?? []) === ['gemini-flash', 'gpt-test']);
expect('list models used bearer', ($modelsHttp->calls[0]['authorization'] ?? '') === 'Bearer sk-test');
expect('list models get', ($modelsHttp->calls[0]['method'] ?? '') === 'GET');

// Task 2.1 / 2.2: WikiAskRunner cache hit, force refresh, failure not cached, and thread_id invalidation.
WikiAskCacheStore::useMemory([]);
$runnerScope = WikiAskCacheStore::scopeHashForTeamIds([15]);
$runnerHttp = new FakeHttpTransport();
$runnerHttp->responses['chat/completions'] = [
    'status' => 200,
    'body' => ['choices' => [['message' => ['content' => 'Onboarding-Antwort [1].']]]],
    'raw' => '',
    'error' => null,
];
$searchCalls = 0;
$searchFn = function ($q) use (&$searchCalls) {
    $searchCalls++;

    return [
        'hits' => [[
            'id' => 'doc-onb',
            'provider' => 'outline',
            'team_id' => 15,
            'title' => 'Onboarding',
            'collection' => 'HR',
            'snippet' => 'Schritt 1',
            'url' => '/doc/onboarding',
            'base_url' => 'https://wiki.example',
        ]],
    ];
};

$firstRun = WikiAskRunner::run(101, $runnerScope, [
    'question' => 'Wie geht Onboarding?',
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $runnerHttp, $searchFn);
expect('first runner call misses cache and hits AI', ($firstRun['status'] ?? '') === 'success' && empty($firstRun['cached']) && count($runnerHttp->calls) === 2 && $searchCalls === 1);

$secondRun = WikiAskRunner::run(101, $runnerScope, [
    'question' => '  wie   geht onboarding? ',
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $runnerHttp, $searchFn);
expect('repeat normalized question hits cache with zero AI/search calls', ($secondRun['status'] ?? '') === 'success' && !empty($secondRun['cached']) && count($runnerHttp->calls) === 2 && $searchCalls === 1);

$runnerHttp->responses['chat/completions'] = [
    'status' => 200,
    'body' => ['choices' => [['message' => ['content' => 'Frisch generiert [1].']]]],
    'raw' => '',
    'error' => null,
];
$forcedRun = WikiAskRunner::run(101, $runnerScope, [
    'question' => 'Wie geht Onboarding?',
    'force' => true,
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $runnerHttp, $searchFn);
expect('force=true bypasses cache and updates entry', ($forcedRun['status'] ?? '') === 'success' && empty($forcedRun['cached']) && ($forcedRun['answer'] ?? '') === 'Frisch generiert [1].' && count($runnerHttp->calls) === 4 && $searchCalls === 2);

$errHttp = new FakeHttpTransport();
$errHttp->responses['chat/completions'] = ['status' => 500, 'body' => ['error' => 'down'], 'raw' => '', 'error' => null];
$errRun = WikiAskRunner::run(101, $runnerScope, [
    'question' => 'Fehlerfrage',
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $errHttp, $searchFn);
expect('failed AI request returns error and is not cached', ($errRun['status'] ?? '') === 'error' && WikiAskCacheStore::findMatch(101, $runnerScope, WikiAskCacheStore::requestHashForQuestion('Fehlerfrage')) === null);

$ticketRun1 = WikiAskRunner::run(101, $runnerScope, [
    'from_ticket' => true,
    'thread_id' => 700,
    'question' => 'Betreff und Mail 1',
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $runnerHttp, $searchFn);
$ticketRun1Again = WikiAskRunner::run(101, $runnerScope, [
    'from_ticket' => true,
    'thread_id' => 700,
    'question' => 'Betreff und Mail 1',
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $runnerHttp, $searchFn);
expect('same thread_id ticket ask hits cache', empty($ticketRun1['cached']) && !empty($ticketRun1Again['cached']));

$ticketRun2 = WikiAskRunner::run(101, $runnerScope, [
    'from_ticket' => true,
    'thread_id' => 701,
    'question' => 'Betreff und Mail 2',
    'endpoint' => 'https://api.example.com/v1',
    'api_key' => 'sk-test',
    'model' => 'gpt-test',
], $runnerHttp, $searchFn);
expect('new thread_id invalidates ticket ask and keeps history', empty($ticketRun2['cached']) && count(WikiAskCacheStore::historyForScope(101, $runnerScope)) === 3);

$routesSrc = (string) file_get_contents(dirname(__DIR__).'/Http/routes.php');
$ctrlSrc = (string) file_get_contents(dirname(__DIR__).'/Http/Controllers/WikiTicketController.php');
expect('ask history delete route and controller exist', strpos($routesSrc, '/wiki/ticket/ask-history/delete') !== false && strpos($ctrlSrc, 'function askHistoryDelete') !== false);

WikiAskCacheStore::clearMemory();

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All wiki ask checks passed\n";
