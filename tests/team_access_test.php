<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\TeamAccess;

class StubTeam
{
    public $id;
    public $first_name;

    public function __construct($id, $name)
    {
        $this->id = $id;
        $this->first_name = $name;
    }
}

class StubUser
{
    public $id;

    public function __construct($id)
    {
        $this->id = $id;
    }
}

$hr = new FakeProvider();
$hr->hits = [
    ['id' => 'a', 'title' => 'HR Policy', 'collection' => 'hr', 'snippet' => 'x', 'url' => '/a'],
];
$support = new FakeProvider();
// Same id as FakeProvider; use one registry with one fake and route by key via subclass.
class KeyedFake extends FakeProvider
{
    public $idValue;
    public $fail = false;

    public function id()
    {
        return $this->idValue;
    }

    public function search($baseUrl, #[\SensitiveParameter] $teamApiKey, $query)
    {
        if ($this->fail) {
            return ['hits' => [], 'error' => 'unreachable'];
        }

        return parent::search($baseUrl, $teamApiKey, $query);
    }
}

$hrProvider = new KeyedFake();
$hrProvider->idValue = 'hr';
$hrProvider->hits = [
    ['id' => 'a', 'title' => 'HR Policy', 'collection' => 'hr', 'snippet' => 'x', 'url' => '/a'],
];
$supportProvider = new KeyedFake();
$supportProvider->idValue = 'support';
$supportProvider->hits = [
    ['id' => 'b', 'title' => 'SLA', 'collection' => 'sup', 'snippet' => 'y', 'url' => '/b'],
];
$brokenProvider = new KeyedFake();
$brokenProvider->idValue = 'broken';
$brokenProvider->fail = true;

$registry = new ProviderRegistry();
$registry->register($hrProvider);
$registry->register($supportProvider);
$registry->register($brokenProvider);

$teams = [
    new StubTeam(1, 'Human Resources'),
    new StubTeam(2, 'Support'),
    new StubTeam(3, 'Broken'),
];
$connections = [
    1 => ['provider' => 'hr', 'api_key' => 'key-hr', 'base_url' => 'https://example.com', 'provider_config_id' => 'c1'],
    2 => ['provider' => 'support', 'api_key' => 'key-sup', 'base_url' => 'https://example.com', 'provider_config_id' => 'c2'],
    3 => ['provider' => 'broken', 'api_key' => 'key-bad', 'base_url' => 'https://example.com', 'provider_config_id' => 'c3'],
];

$accessBoth = new TeamAccess(
    $registry,
    function ($userId) use ($teams) {
        return $userId === 10 ? [$teams[0], $teams[1]] : [];
    },
    function ($team) use ($connections) {
        return isset($connections[$team->id]) ? $connections[$team->id] : null;
    }
);

$userBoth = new StubUser(10);
$conn = $accessBoth->connectionsForUser($userBoth);
expect('two teams', count($conn) === 2);
$searchBoth = $accessBoth->search($userBoth, 'https://example.com', 'policy');
expect('union of hits', count($searchBoth['hits']) === 2);
expect('no errors for healthy keys', $searchBoth['errors'] === []);

$accessOne = new TeamAccess(
    $registry,
    function ($userId) use ($teams) {
        return $userId === 11 ? [$teams[0]] : [];
    },
    function ($team) use ($connections) {
        return isset($connections[$team->id]) ? $connections[$team->id] : null;
    }
);
$searchOne = $accessOne->search(new StubUser(11), 'https://example.com', 'policy');
expect('one team hits', count($searchOne['hits']) === 1 && $searchOne['hits'][0]['id'] === 'a');

$accessFail = new TeamAccess(
    $registry,
    function ($userId) use ($teams) {
        return $userId === 12 ? [$teams[0], $teams[2]] : [];
    },
    function ($team) use ($connections) {
        return isset($connections[$team->id]) ? $connections[$team->id] : null;
    }
);
$searchFail = $accessFail->search(new StubUser(12), 'https://example.com', 'policy');
expect('failed key keeps other hits', count($searchFail['hits']) === 1 && $searchFail['hits'][0]['id'] === 'a');
expect('failed key reports error', count($searchFail['errors']) === 1 && $searchFail['errors'][0]['team_id'] === 3);

$accessNone = new TeamAccess(
    $registry,
    function () {
        return [];
    },
    function () {
        return null;
    }
);
$searchNone = $accessNone->search(new StubUser(13), 'https://example.com', 'policy');
expect('no team no hits', $searchNone['hits'] === [] && $searchNone['errors'] === []);

$scrubbed = TeamAccess::scrubSecrets([
    'status' => 'success',
    'api_key' => 'secret',
    'admin_api_key' => 'admin-secret',
    'hits' => [['id' => '1', 'title' => 'HR']],
    'nested' => ['authorization' => 'Bearer x', 'ok' => true],
]);
expect('api_key removed', !array_key_exists('api_key', $scrubbed));
expect('admin_api_key removed', !array_key_exists('admin_api_key', $scrubbed));
expect('nested auth removed', !array_key_exists('authorization', $scrubbed['nested']));
expect('hits kept', $scrubbed['hits'][0]['title'] === 'HR');

// Ensure public connection view never includes the key.
require_once dirname(__DIR__).'/Support/TeamConnection.php';
$view = \Modules\Wiki\Support\TeamConnection::publicView([
    'provider' => 'outline',
    'api_key' => 'super-secret',
]);
expect('public view has no api_key', !array_key_exists('api_key', $view) && $view['has_key'] === true);

$multi = new TeamAccess(
    $registry,
    function () use ($teams) {
        return [$teams[0], $teams[1]];
    },
    function ($team) {
        if ((int) $team->id === 1) {
            return ['provider' => 'outline', 'api_key' => 'key-a'];
        }
        if ((int) $team->id === 2) {
            return ['provider' => 'outline', 'api_key' => 'key-b'];
        }

        return null;
    }
);
$reader = new FakeProvider();
$reader->denyReadKeys = ['key-a'];
$doc = $multi->readFirst(new StubUser(1), 'https://example.com', $reader, 0, 'outline', 'doc-9');
expect('second team read succeeds', !isset($doc['error']) && $doc['id'] === 'doc-9');

// Ticket + mailbox dual access on same provider_config_id
class StubMailbox
{
    public $id;
    public $name;

    public function __construct($id, $name)
    {
        $this->id = $id;
        $this->name = $name;
    }

    public function userHasAccess($userId)
    {
        return true;
    }
}

class StubConversation
{
    public $mailbox;

    public function __construct($mailbox)
    {
        $this->mailbox = $mailbox;
    }

    public function userHasAccessToMailbox($userId)
    {
        return true;
    }
}

$sharedProvider = new KeyedFake();
$sharedProvider->idValue = 'outline';
$sharedProvider->hits = [
    ['id' => 'doc-1', 'title' => 'Shared', 'collection' => 'c', 'snippet' => 's', 'url' => '/d'],
];
$sharedRegistry = new ProviderRegistry();
$sharedRegistry->register($sharedProvider);

$mbox = new StubMailbox(99, 'Support Inbox');
$conv = new StubConversation($mbox);
$dual = new TeamAccess(
    $sharedRegistry,
    function () use ($teams) {
        return [$teams[0]];
    },
    function ($team) {
        return [
            'provider' => 'outline',
            'api_key' => 'team-key',
            'base_url' => 'https://wiki.example.com',
            'provider_config_id' => 'cfg-shared',
        ];
    },
    function () use ($mbox) {
        return $mbox;
    },
    function () {
        return [
            'provider' => 'outline',
            'api_key' => 'mbox-key',
            'base_url' => 'https://wiki.example.com',
            'provider_config_id' => 'cfg-shared',
        ];
    }
);

$ticketConns = $dual->connectionsForTicket(new StubUser(10), $conv);
expect('ticket has mailbox then team', count($ticketConns) === 2
    && (int) $ticketConns[0]['mailbox_id'] === 99
    && (int) $ticketConns[0]['team_id'] === 0
    && (int) $ticketConns[1]['team_id'] === 1);

$dualSearch = $dual->searchForTicket(new StubUser(10), $conv, 'shared');
expect('duplicate doc collapses to one', count($dualSearch['hits']) === 1);
expect('mailbox hit wins', (int) $dualSearch['hits'][0]['mailbox_id'] === 99 && (int) $dualSearch['hits'][0]['team_id'] === 0);

// Different provider configs must not collapse
$otherProvider = new KeyedFake();
$otherProvider->idValue = 'outline';
$otherProvider->hits = [
    ['id' => '42', 'title' => 'Host B', 'collection' => 'c', 'snippet' => 's', 'url' => '/42'],
];
// Same registry type id — two connections with different config ids and base URLs
$hostA = new KeyedFake();
$hostA->idValue = 'outline';
$hostA->hits = [
    ['id' => '42', 'title' => 'Host A', 'collection' => 'c', 'snippet' => 's', 'url' => '/42'],
];
$hostRegistry = new ProviderRegistry();
$hostRegistry->register($hostA);
$split = new TeamAccess(
    $hostRegistry,
    function () use ($teams) {
        return [$teams[0]];
    },
    function () {
        return [
            'provider' => 'outline',
            'api_key' => 'a',
            'base_url' => 'https://a.example.com',
            'provider_config_id' => 'cfg-a',
        ];
    },
    function () use ($mbox) {
        return $mbox;
    },
    function () {
        return [
            'provider' => 'outline',
            'api_key' => 'b',
            'base_url' => 'https://b.example.com',
            'provider_config_id' => 'cfg-b',
        ];
    }
);
// Both return id 42 via same FakeProvider instance — searchConnections will call same hits twice
$splitHits = $split->searchForTicket(new StubUser(10), $conv, 'x');
expect('different configs keep both hits', count($splitHits['hits']) === 2);

expect(
    'dedupe key uses config id',
    TeamAccess::dedupeConfigKey(['provider_config_id' => 'cfg-a', 'provider' => 'outline']) === 'cfg-a'
);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All team access checks passed\n";
